<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Protège une route mutative contre la répétition d'une même requête. */
final class IdempotencyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = (int) ($request->user()?->getAuthIdentifier() ?? 0);
        abort_unless($userId > 0, 401, 'Authentification requise.');

        $key = trim((string) $request->header('Idempotency-Key'));
        if (!preg_match('/\A[A-Za-z0-9._:-]{16,100}\z/D', $key)) {
            return response()->json([
                'success' => false,
                'message' => 'Un en-tête Idempotency-Key de 16 à 100 caractères est obligatoire.',
            ], 400);
        }

        if ($request->allFiles() !== []) {
            return response()->json(['success' => false, 'message' => 'Le middleware d’idempotence ne prend pas en charge les transferts de fichiers.'], 415);
        }

        $path = $request->getPathInfo();
        $route = strtoupper($request->method()).' '.hash('sha256', $path);
        $input = $request->all();
        unset($input['_token']);
        $body = [
    'path' => $path,
    'query' => $request->query->all(),
    'input' => $input,
];

try {
    $canonical = json_encode(
        $this->canonicalize($body),
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_PRESERVE_ZERO_FRACTION |
        JSON_THROW_ON_ERROR
    );
} catch (\JsonException) {
    return response()->json([
        'success' => false,
        'message' => 'Impossible de normaliser les données de la requête.',
    ], 400);
}

$fingerprint = hash('sha256', $route."\n".$canonical);
        $now = now();

        return DB::transaction(function () use ($request, $next, $key, $userId, $route, $fingerprint, $now): Response {
           $existing = DB::table('MATIGO_IDEMPOTENCY_KEY')
    ->where('id_user', $userId)
    ->where('id_user', $userId)
    ->lockForUpdate()
    ->first();

            if ($existing && Carbon::parse($existing->expire_le)->lessThanOrEqualTo($now)) {
                DB::table('MATIGO_IDEMPOTENCY_KEY')->where('id_user', $userId)->delete();
                $existing = null;
            }

            if ($existing) {
                if ((int) $existing->id_user !== $userId || $existing->route !== $route || !hash_equals($existing->empreinte_requete, $fingerprint)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cette clé d’idempotence a déjà été utilisée pour une autre requête.',
                    ], 409);
                }

                if ($existing->code_http === null || $existing->reponse === null) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Une requête identique est déjà en cours de traitement.',
                    ], 409);
                }

                $payload = is_array($existing->reponse) ? $existing->reponse : json_decode((string) $existing->reponse, true);
                if (!is_array($payload)) {
                    return response()->json(['success' => false, 'message' => 'Réponse idempotente invalide.'], 409);
                }
                if (isset($payload['meta']) && is_array($payload['meta']) && array_key_exists('request_id', $payload['meta'])) {
                    $payload['meta']['request_id'] = $request->attributes->get('request_id');
                }

                return response()->json($payload, (int) $existing->code_http);
            }

            DB::table('MATIGO_IDEMPOTENCY_KEY')->insertOrIgnore([
                'cle' => $key,
                'id_user' => $userId,
                'route' => $route,
                'empreinte_requete' => $fingerprint,
                'code_http' => null,
                'reponse' => null,
                'expire_le' => $now->copy()->addHours(24),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $record = DB::table('MATIGO_IDEMPOTENCY_KEY')->where('id_user', $userId)->lockForUpdate()->first();
            if (!$record || (int) $record->id_user !== $userId || $record->route !== $route || !hash_equals($record->empreinte_requete, $fingerprint)) {
                return response()->json(['success' => false, 'message' => 'Conflit de clé d’idempotence.'], 409);
            }

            $response = $next($request);
            $payload = $response instanceof JsonResponse ? $response->getData(true) : null;

            if ($response->getStatusCode() < 500 && is_array($payload)) {
                DB::table('MATIGO_IDEMPOTENCY_KEY')->where('id_user', $userId)->update([
                    'code_http' => $response->getStatusCode(),
                    'reponse' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => now(),
                ]);
            } else {
                // Une réponse serveur 5xx ne doit pas figer une opération qui doit pouvoir être retentée.
                DB::table('MATIGO_IDEMPOTENCY_KEY')->where('id_user', $userId)->delete();
            }

            return $response;
        }, 3);
    }

    private function canonicalize(mixed $value): mixed
{
    if (!is_array($value)) {
        return $value;
    }

    foreach ($value as $key => $nestedValue) {
        $value[$key] = $this->canonicalize($nestedValue);
    }

    // Les objets JSON sont triés par clé.
    // Les tableaux JSON conservent leur ordre.
    if (!array_is_list($value)) {
        ksort($value, SORT_STRING);
    }

    return $value;
}
}
