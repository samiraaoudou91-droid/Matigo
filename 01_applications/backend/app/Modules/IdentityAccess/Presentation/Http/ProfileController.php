<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ProfileController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function update(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $data = Validator::make($request->all(), [
            'nom' => ['sometimes', 'required', 'string', 'max:80'],
            'prenom' => ['sometimes', 'nullable', 'string', 'max:80'],
            'telephone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['missing'], 'mot_de_passe' => ['missing'],
            'id_role' => ['missing'], 'id_service' => ['missing'], 'statut' => ['missing'],
        ])->validate();
        if ($data === []) {
            throw ValidationException::withMessages(['profil' => 'Aucun champ non sensible à modifier.']);
        }

        $updated = DB::transaction(function () use ($actorId, $data, $request): object {
            $before = DB::table('UTILISATEUR')->where('id_user', $actorId)->lockForUpdate()->first();
            if (!$before || $before->statut !== 'ACTIF') {
                throw new AuthorizationException('Compte utilisateur indisponible.');
            }
            DB::table('UTILISATEUR')->where('id_user', $actorId)->update($data);
            $after = DB::table('UTILISATEUR')->where('id_user', $actorId)->first();
            $this->audit->record('PROFILE_UPDATED_SELF', 'UTILISATEUR', $actorId, $actorId, $request->ip(), null,
                array_intersect_key((array) $before, $data), array_intersect_key((array) $after, $data));
            return $after;
        }, 3);

        return response()->json(['success' => true, 'data' => [
            'id_user' => (int) $updated->id_user, 'nom' => $updated->nom,
            'prenom' => $updated->prenom, 'email' => $updated->email,
            'telephone' => $updated->telephone,
        ]]);
    }
}
