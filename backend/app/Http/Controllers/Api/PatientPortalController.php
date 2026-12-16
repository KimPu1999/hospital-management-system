<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 23 boundary. Patient data is not fabricated and staff APIs are not exposed to portal callers. */
class PatientPortalController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires an authenticated patient account, verified patient link, active patient context, consent scope, and configured authoritative service. No clinical, appointment, payment, insurance, message, or notification record was created.",'code'=>'PATIENT_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available or is not released to this patient context.",'code'=>'PATIENT_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} {$action} requires patient authorization, verified link, consent/release policy, and the configured authoritative service. No record or consent state was changed.",'code'=>'PATIENT_AUTHORIZATION_REQUIRED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function publicIndex(Request $request, string $resource, ?string $slug = null): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>"Published {$resource} only; no private or unverified directory data is exposed.",'data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function auth(Request $request, string $action): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"Patient {$action} requires the configured patient identity and authentication service. No credential, session, or account state was changed.",'code'=>'PATIENT_AUTH_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
