<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 24 boundary. Clinical writes require server-side scope, context, assignment and workflow validation. */
class StaffMobileController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires authenticated staff, active device/session, hospital context, professional scope, patient assignment and the configured canonical clinical service. No clinical record, medication administration, order, note, attendance or sync operation was created.",'code'=>'STAFF_MOBILE_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available in the authorized staff context.",'code'=>'STAFF_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = preg_match('/patient|encounter|note|prescription|laboratory|radiology|medication|emar|bcma|nursing|observation|handover|discharge|critical/i',$resource) === 1;
        return response()->json(['success'=>false,'message'=>$clinical?'Clinical privilege, patient identity, encounter context, assignment, version check and server-side workflow validation are required; no clinical state was changed.':"{$resource} {$action} requires the configured staff mobile workflow and authorization.",'code'=>$clinical?'CLINICAL_AUTHORIZATION_REQUIRED':'STAFF_MOBILE_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
