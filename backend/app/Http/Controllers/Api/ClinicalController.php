<?php

namespace App\Http\Controllers\Api;

use App\Services\ClinicalReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalController
{
    public function __construct(private readonly ClinicalReadService $reader) {}

    public function index(Request $request, string $resource): JsonResponse { return $this->collection($request, $resource); }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires the configured clinical domain service and authorization policy.",'code'=>'CLINICAL_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function nestedIndex(Request $request, string $id, string $resource): JsonResponse { return $this->collection($request, $resource, ['encounter_id'=>$id]); }
    public function nestedStore(Request $request, string $id, string $resource): JsonResponse { return $this->store($request, $resource); }

    public function show(Request $request, string $id): JsonResponse
    {
        $result = $this->reader->find($request, 'encounters', $id);
        return $this->single($request, 'Encounter', $result);
    }

    public function transition(Request $request, string $id, string $action): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"Clinical {$action} is not enabled until the clinical service and signing policy are configured.",'code'=>'CLINICAL_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    private function collection(Request $request, string $resource, array $filters = []): JsonResponse
    {
        $result = $this->reader->paginate($request, $resource, $filters);
        if ($result['status'] !== 200) return response()->json(['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'meta'=>['request_id'=>$request->header('X-Request-ID')]], $result['status']);
        $rows = $result['rows'];
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved from PostgreSQL','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql','pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }

    private function single(Request $request, string $label, array $result): JsonResponse
    {
        return response()->json($result['status'] === 200
            ? ['success'=>true,'message'=>$label.' retrieved from PostgreSQL','data'=>$result['row'],'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']]
            : ['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'meta'=>['request_id'=>$request->header('X-Request-ID')]], $result['status']);
    }
}
