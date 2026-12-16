<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 13 boundary. Clinical protocols, measurements, scores, alerts and device data are not fabricated. */
class CriticalCareController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped clinical service and institutional authorization. No emergency, ICU, NICU, triage, score, monitoring, or device record was created.",'code'=>'CRITICAL_CARE_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = preg_match('/triage|score|alert|monitor|ventilation|infusion|newborn|feeding|discharge|encounter|observation|resuscitation/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$clinical?'Institution-approved clinical validation and connected services are required; no clinical decision, score, alert, measurement, treatment, or disposition was produced.':"{$resource} {$action} requires the configured critical-care workflow and applicable authorization.",'code'=>$clinical?'CLINICAL_VALIDATION_REQUIRED':'CRITICAL_CARE_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
