<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 26 boundary. Analytics is derived-only and AI never writes clinical/financial records. */
class AnalyticsController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'scope'=>'authorized tenant/hospital scope only','pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires validated data lineage, authorized scope, metric/report policy and configured analytics service. No dashboard, report, pipeline, forecast or AI request was created.",'code'=>'ANALYTICS_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} is not available in the authorized analytics scope.",'code'=>'ANALYTICS_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $ai = preg_match('/ai|draft|model|prompt|capabilit|knowledge/i',$resource) === 1;
        $clinical = preg_match('/patient|clinical|medical|quality|safety/i',$resource) === 1;
        $message = $ai ? 'AI capability approval, tenant scope, purpose, model/prompt governance and human review are required; no AI output was accepted or clinical/financial record changed.' : ($clinical ? 'Clinical analytics requires minimum-necessary scope, approved metric definition, source lineage and privacy controls; no patient-level clinical fact was produced.' : "{$resource} {$action} requires the configured analytics workflow and authorization.");
        return response()->json(['success'=>false,'message'=>$message,'code'=>$ai?'AI_GOVERNANCE_REQUIRED':($clinical?'CLINICAL_ANALYTICS_AUTHORIZATION_REQUIRED':'ANALYTICS_WORKFLOW_NOT_CONFIGURED'),'request_id'=>$request->header('X-Request-ID')],503);
    }
}
