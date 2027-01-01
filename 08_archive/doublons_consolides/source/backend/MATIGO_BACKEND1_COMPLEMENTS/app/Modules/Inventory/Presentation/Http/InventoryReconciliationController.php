<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Application\InventoryReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InventoryReconciliationController extends Controller
{
    public function __construct(private readonly InventoryReconciliationService $service)
    {
    }

    public function start(Request $request, int $campaignId): JsonResponse
    {
        $count = $this->service->startCampaign($campaignId, (int) $request->user()->id_user, $request->ip());

        return response()->json([
            'success' => true,
            'data' => ['id_campagne' => $campaignId, 'biens_cibles' => $count],
            'message' => 'Campagne démarrée et périmètre de référence figé.',
        ]);
    }

    public function close(Request $request, int $campaignId): JsonResponse
    {
        $result = $this->service->closeCampaign($campaignId, (int) $request->user()->id_user, $request->ip());

        return response()->json([
            'success' => true,
            'data' => $result,
            'message' => 'Rapprochement calculé, agrégats enregistrés et campagne clôturée.',
        ]);
    }

    public function report(Request $request, int $campaignId): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 25)));

        return response()->json([
            'success' => true,
            'data' => $this->service->report($campaignId, (int) $request->user()->id_user, $perPage),
        ]);
    }
}
