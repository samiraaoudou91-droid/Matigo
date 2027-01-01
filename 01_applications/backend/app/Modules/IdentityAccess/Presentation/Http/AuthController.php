<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Infrastructure\Persistence\UserModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

final class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $rawEmail = $request->input('email');
        if (is_string($rawEmail)) {
            $request->merge(['email' => mb_strtolower(trim($rawEmail))]);
        }
        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
            'password' => ['required', 'string', 'max:256'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = $data['email'];
        $user = UserModel::query()
            ->whereRaw('LOWER("email") = ?', [$email])
            ->first();

        if (!$user || $user->statut !== 'ACTIF' || !Hash::check($data['password'], $user->mot_de_passe)) {
            Log::notice('MATIGO authentication failure', [
                'email_fingerprint' => hash('sha256', $email),
                'ip' => $request->ip(),
                'request_id' => $request->attributes->get('request_id'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Identifiants invalides ou compte indisponible.',
            ], 401);
        }

        if (Hash::needsRehash($user->mot_de_passe)) {
            $user->forceFill(['mot_de_passe' => Hash::make($data['password'])])->save();
        }

        $tokenMinutes = max(5, min(1440, (int) config('matigo.token_expiration_minutes', 480)));
        $expires = now()->addMinutes($tokenMinutes);
        $token = $user->createToken($data['device_name'] ?? 'MATIGO client', ['matigo:api'], $expires);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expires->toISOString(),
                'user' => [
                    'id' => $user->id_user,
                    'nom' => $user->nom,
                    'prenom' => $user->prenom,
                    'email' => $user->email,
                    'id_role' => $user->id_role,
                    'id_service' => $user->id_service,
                ],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['success' => true, 'message' => 'Session clôturée.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id_user,
                'nom' => $user->nom,
                'prenom' => $user->prenom,
                'email' => $user->email,
                'statut' => $user->statut,
                'id_role' => $user->id_role,
                'id_service' => $user->id_service,
            ],
        ]);
    }
}
