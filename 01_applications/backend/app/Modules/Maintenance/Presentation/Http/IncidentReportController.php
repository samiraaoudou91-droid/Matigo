<?php

declare(strict_types=1);

namespace App\Modules\Maintenance\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class IncidentReportController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'maintenance.report')) {
            throw new AuthorizationException('Permission maintenance.report requise.');
        }

        $data = Validator::make($request->all(), [
            'nature_incident' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:10000'],
            'niveau_urgence' => ['nullable', 'string', 'max:30'],
            'id_bien' => ['nullable', 'integer', 'min:1', 'exists:BIEN,id_bien'],
        ])->validate();

        if (!empty($data['id_bien'])) {
            $assigned = DB::table('AFFECTATION')->where('id_bien', (int) $data['id_bien'])
                ->where('id_user', $actorId)->where('statut', 'ACTIVE')->exists();
            if (!$assigned) {
                throw ValidationException::withMessages(['id_bien' => 'Le bien indiqué ne figure pas parmi vos biens affectés.']);
            }
        }

        $id = DB::transaction(function () use ($data, $actorId, $request): int {
            $id = (int) DB::table('INCIDENT')->insertGetId([
                'nature_incident' => $data['nature_incident'],
                'description' => $data['description'] ?? null,
                'statut' => 'SIGNALE',
                'niveau_urgence' => $data['niveau_urgence'] ?? null,
                'date_signalement' => now(),
                'date_resolution' => null,
                'id_user' => $actorId,
                'id_bien' => $data['id_bien'] ?? null,
            ], 'id_incident');
            $this->audit->record('INCIDENT_REPORTED_SELF', 'INCIDENT', $id, $actorId, $request->ip(), null, [], [
                'nature_incident' => $data['nature_incident'], 'id_bien' => $data['id_bien'] ?? null,
            ]);
            return $id;
        }, 3);

        return response()->json(['success' => true, 'data' => ['id_incident' => $id], 'message' => 'Signalement enregistré.'], 201);
    }
}
