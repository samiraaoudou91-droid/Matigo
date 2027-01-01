<?php

declare(strict_types=1);

namespace App\Modules\Shared\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ReferenceDataController extends Controller
{
    private const RESOURCES = [
        'services' => [
            'table' => 'SERVICE', 'key' => 'id_service',
            'fields' => ['nom_service', 'description', 'statut'],
            'search' => ['nom_service', 'description'],
        ],
        'organismes' => [
            'table' => 'ORGANISME', 'key' => 'id_organisme',
            'fields' => ['nom_organisme', 'type_organisme', 'adresse', 'email', 'telephone'],
            'search' => ['nom_organisme', 'type_organisme', 'email'],
        ],
    ];

    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, 'referential.read');
        $query = DB::table($definition['table']);
        if ($resource === 'services' && $request->filled('statut')) {
            $query->where('statut', (string) $request->query('statut'));
        }
        $this->search($query, $definition, $request);
        $page = $query->orderBy($definition['key'])->paginate(max(1, min(100, (int) $request->query('per_page', 25))));

        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }

    public function show(Request $request, string $resource, int $id): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, 'referential.read');
        $record = DB::table($definition['table'])->where($definition['key'], $id)->first();
        if (!$record) {
            throw new NotFoundHttpException('Référentiel introuvable.');
        }
        return response()->json(['success' => true, 'data' => $record]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, 'referential.manage');
        $data = Validator::make($request->all(), $this->createRules($resource))->validate();
        $data = array_intersect_key($data, array_flip($definition['fields']));
        $actorId = (int) $request->user()->id_user;

        $record = DB::transaction(function () use ($definition, $data, $actorId, $request): object {
            $id = DB::table($definition['table'])->insertGetId($data, $definition['key']);
            $after = DB::table($definition['table'])->where($definition['key'], $id)->first();
            $this->audit->record('REFERENCE_CREATED', $definition['table'], (int) $id, $actorId, $request->ip(), null, [], (array) $after);
            return $after;
        }, 3);

        return response()->json(['success' => true, 'data' => $record], 201);
    }

    public function update(Request $request, string $resource, int $id): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, 'referential.manage');
        $data = Validator::make($request->all(), $this->updateRules($resource, $id))->validate();
        $data = array_intersect_key($data, array_flip($definition['fields']));
        if ($data === []) {
            return response()->json(['success' => false, 'message' => 'Aucune donnée modifiable fournie.'], 422);
        }
        $actorId = (int) $request->user()->id_user;

        $record = DB::transaction(function () use ($definition, $data, $id, $actorId, $request): object {
            $query = DB::table($definition['table'])->where($definition['key'], $id);
            $before = $query->lockForUpdate()->first();
            if (!$before) {
                throw new NotFoundHttpException('Référentiel introuvable.');
            }
            DB::table($definition['table'])->where($definition['key'], $id)->update($data);
            $after = DB::table($definition['table'])->where($definition['key'], $id)->first();
            $this->audit->record('REFERENCE_UPDATED', $definition['table'], $id, $actorId, $request->ip(), null, (array) $before, (array) $after);
            return $after;
        }, 3);

        return response()->json(['success' => true, 'data' => $record]);
    }

    private function definition(string $resource): array
    {
        if (!isset(self::RESOURCES[$resource])) {
            throw new NotFoundHttpException('Référentiel inconnu.');
        }
        return self::RESOURCES[$resource];
    }

    private function createRules(string $resource): array
    {
        if ($resource === 'services') {
            return [
                'nom_service' => ['required', 'string', 'max:100', Rule::unique('SERVICE', 'nom_service')],
                'description' => ['nullable', 'string', 'max:250'],
                'statut' => ['sometimes', 'required', 'string', 'max:30'],
            ];
        }
        return [
            'nom_organisme' => ['required', 'string', 'max:150'],
            'type_organisme' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
        ];
    }

    private function updateRules(string $resource, int $id): array
    {
        if ($resource === 'services') {
            return [
                'nom_service' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('SERVICE', 'nom_service')->ignore($id, 'id_service')],
                'description' => ['sometimes', 'nullable', 'string', 'max:250'],
                'statut' => ['sometimes', 'required', 'string', 'max:30'],
            ];
        }
        return [
            'nom_organisme' => ['sometimes', 'required', 'string', 'max:150'],
            'type_organisme' => ['sometimes', 'nullable', 'string', 'max:50'],
            'adresse' => ['sometimes', 'nullable', 'string', 'max:150'],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'telephone' => ['sometimes', 'nullable', 'string', 'max:30'],
        ];
    }

    private function authorize(Request $request, string $permission): void
    {
        if (!$request->user() || !$this->permissions->allows((int) $request->user()->id_user, $permission)) {
            throw new AuthorizationException('Permission de référentiel insuffisante.');
        }
    }

    private function search(Builder $query, array $definition, Request $request): void
    {
        if (!$request->filled('q')) {
            return;
        }
        $term = mb_substr(trim((string) $request->query('q')), 0, 100);
        if ($term === '') {
            return;
        }
        $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $term);
        $query->where(function (Builder $nested) use ($definition, $escaped): void {
            foreach ($definition['search'] as $column) {
                $nested->orWhere($column, 'ILIKE', '%'.$escaped.'%');
            }
        });
    }
}
