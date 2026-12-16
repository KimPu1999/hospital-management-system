<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace('-',' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires the configured clinical domain service and authorization policy.",'code'=>'CLINICAL_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function nestedIndex(Request $request, string $id, string $resource): JsonResponse
    {
        return $this->index($request, $resource);
    }

    public function nestedStore(Request $request, string $id, string $resource): JsonResponse
    {
        return $this->store($request, $resource);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>'Encounter not found','code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    public function transition(Request $request, string $id, string $action): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"Clinical {$action} is not enabled until the clinical service and signing policy are configured.",'code'=>'CLINICAL_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
