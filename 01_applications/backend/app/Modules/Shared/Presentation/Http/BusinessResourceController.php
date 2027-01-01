<?php

declare(strict_types=1);

namespace App\Modules\Shared\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use App\Modules\Shared\Application\BusinessResourceCatalog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class BusinessResourceController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, $definition['read']);
        $query = DB::table($definition['table']);
        $this->applyScope($query, $definition, $request);
        if (isset($definition['filters']) && in_array('statut', $definition['filters'], true) && $request->filled('statut')) {
            $query->where('statut', (string) $request->query('statut'));
        }
        if ($request->filled('q')) {
            $term = mb_substr(trim((string) $request->query('q')), 0, 100);
            if ($term !== '') {
                $query->where(function (Builder $nested) use ($definition, $term): void {
                    foreach ($definition['search'] as $column) {
                        $nested->orWhere($column, 'ILIKE', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%');
                    }
                });
            }
        }
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));
        $page = $query->orderBy($definition['key'])->paginate($perPage);
        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(), 'total' => $page->total(),
        ]]);
    }

    public function show(Request $request, int $id, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, $definition['read']);
        $query = DB::table($definition['table'])->where($definition['key'], $id);
        $this->applyScope($query, $definition, $request);
        $record = $query->first();
        if (!$record) throw new NotFoundHttpException('Ressource introuvable.');
        return response()->json(['success' => true, 'data' => $record]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, $definition['create']);
        $data = Validator::make($request->all(), $definition['create_rules'])->validate();
        $data = $this->normalizeExactDecimals($resource, $data);
        $data = array_intersect_key($data, array_flip($definition['fields']));
        $actorId = (int) $request->user()->id_user;
        if (isset($definition['owner'])) $data[$definition['owner']] = $actorId;

        $record = DB::transaction(function () use ($definition, $data, $actorId, $request): object {
            $id = DB::table($definition['table'])->insertGetId($data, $definition['key']);
            $record = DB::table($definition['table'])->where($definition['key'], $id)->first();
            $this->audit->record('CREATE', $definition['table'], (int) $id, $actorId, $request->ip(), null, [], (array) $record);
            return $record;
        }, 3);
        return response()->json(['success' => true, 'data' => $record], 201);
    }

    public function update(Request $request, int $id, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $this->authorize($request, $definition['update']);
        $data = Validator::make($request->all(), $definition['update_rules'])->validate();
        $data = $this->normalizeExactDecimals($resource, $data);
        $data = array_intersect_key($data, array_flip($definition['fields']));
        if ($data === []) return response()->json(['success' => false, 'message' => 'Aucune donnée modifiable fournie.'], 422);
        $actorId = (int) $request->user()->id_user;

        $record = DB::transaction(function () use ($definition, $data, $id, $actorId, $request): object {
            $query = DB::table($definition['table'])->where($definition['key'], $id);
            $this->applyScope($query, $definition, $request);
            $before = $query->lockForUpdate()->first();
            if (!$before) throw new NotFoundHttpException('Ressource introuvable.');
            DB::table($definition['table'])->where($definition['key'], $id)->update($data);
            $after = DB::table($definition['table'])->where($definition['key'], $id)->first();
            $this->audit->record('UPDATE', $definition['table'], $id, $actorId, $request->ip(), null, (array) $before, (array) $after);
            return $after;
        }, 3);
        return response()->json(['success' => true, 'data' => $record]);
    }

    /**
     * PostgreSQL DECIMAL reçoit une chaîne canonique. Les floats JSON sont refusés
     * afin de ne jamais persister une approximation binaire silencieuse.
     */
    private function normalizeExactDecimals(string $resource, array $data): array
    {
        $decimalFields = match ($resource) {
            'articles' => ['seuil_alert'],
            'biens' => ['valeur_acquisition'],
            default => [],
        };

        foreach ($decimalFields as $field) {
            if (!array_key_exists($field, $data) || $data[$field] === null) {
                continue;
            }
            if (!is_string($data[$field]) && !is_int($data[$field])) {
                throw ValidationException::withMessages([
                    $field => 'Transmettre une chaîne décimale ou un entier, jamais un nombre JSON flottant.',
                ]);
            }
            try {
                $data[$field] = DecimalAmount::fromInput($data[$field])->toDatabase();
            } catch (\InvalidArgumentException $exception) {
                throw ValidationException::withMessages([$field => $exception->getMessage()]);
            }
        }

        return $data;
    }

    private function definition(string $resource): array
    {
        $definition = BusinessResourceCatalog::get($resource);
        if ($definition === null) throw new NotFoundHttpException('Ressource API inconnue.');
        return $definition;
    }

    private function authorize(Request $request, string $permission): void
    {
        if (!$request->user() || !$this->permissions->allows((int) $request->user()->id_user, $permission)) {
            throw new AuthorizationException('Permission insuffisante.');
        }
    }

    private function applyScope(Builder $query, array $definition, Request $request): void
    {
        if (isset($definition['owner']) && !$this->permissions->allows((int) $request->user()->id_user, $definition['read'].'.all')) {
            $query->where($definition['owner'], (int) $request->user()->id_user);
        }
    }
}
