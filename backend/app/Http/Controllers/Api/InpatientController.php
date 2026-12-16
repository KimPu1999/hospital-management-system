<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 12 IPD API boundary; no occupancy, patient, clinical, or billing facts are fabricated. */
class InpatientController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace('-',' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires the configured inpatient service, patient authorization, and transactional workflow.",'code'=>'IPD_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = str_contains($resource,'discharge') || str_contains($resource,'medication') || str_contains($resource,'clinical') || str_contains($resource,'encounter');
        return response()->json(['success'=>false,'message'=>$clinical?'Inpatient clinical authorization and signing services are unavailable; no admission, allocation, medication, discharge, or clinical decision is presented.':"{$resource} {$action} requires the configured inpatient service and applicable authorization.",'code'=>$clinical?'IPD_CLINICAL_SERVICE_UNAVAILABLE':'IPD_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
