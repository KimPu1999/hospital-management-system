<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 17 boundary. Dispatch, GPS, video, referral and rehabilitation facts are not fabricated. */
class ConnectedCareController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped connected-care service and authorized workflow. No dispatch, GPS, video, referral, transfer, message, or rehabilitation record was created.",'code'=>'CONNECTED_CARE_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = preg_match('/transport|dispatch|gps|location|prehospital|handoff|referral|transfer|telemedicine|video|message|rehabilitation|therapy|session|program|patient/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$clinical?'Qualified institutional validation and connected provider services are required; no dispatch decision, GPS location, video session, referral acceptance, transfer, clinical message, therapy intervention, or rehabilitation recommendation was produced.':"{$resource} {$action} requires the configured connected-care workflow and applicable authorization.",'code'=>$clinical?'CLINICAL_VALIDATION_REQUIRED':'CONNECTED_CARE_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
