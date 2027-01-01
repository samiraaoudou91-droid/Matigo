<?php
namespace App\Modules\System\Presentation\Http;
use Illuminate\Support\Facades\DB; use Illuminate\Http\JsonResponse;
class HealthController { public function __invoke(): JsonResponse { try { DB::select('SELECT 1'); return response()->json(['success'=>true,'data'=>['status'=>'ok','database'=>'reachable','service'=>'matigo-api','version'=>'v1']]); } catch (\Throwable $e) { report($e); return response()->json(['success'=>false,'data'=>['status'=>'degraded','database'=>'unavailable']],503); } } }
