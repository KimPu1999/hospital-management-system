<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 14 API boundary. No medication, barcode, staffing, or clinical facts are fabricated. */
class NursingController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped nursing service and authorized clinical workflow. No nursing, medication, barcode, or patient record was created.",'code'=>'NURSING_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = preg_match('/emar|bcma|medication|barcode|wristband|assessment|care-plan|observation|handoff|escalation|wound|discharge|patient-assignment/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$clinical?'Qualified institutional validation and connected clinical authorization are required; no medication administration, barcode verification, assignment transfer, assessment, or clinical decision was produced.':"{$resource} {$action} requires the configured nursing workflow and applicable authorization.",'code'=>$clinical?'CLINICAL_VALIDATION_REQUIRED':'NURSING_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
