<?php
namespace App\Http\Controllers\Api;

use App\Services\ClinicalReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 10 LIMS API boundary. No clinical results or laboratory rules are fabricated. */
class LaboratoryController
{
    public function __construct(private readonly ClinicalReadService $reader) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $result = $this->reader->paginate($request, $resource);
        if ($result['status'] !== 200) return response()->json(['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
        $rows = $result['rows'];
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved from PostgreSQL','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql','pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires the configured laboratory service, patient authorization, and transactional workflow.",'code'=>'LABORATORY_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        $result = $this->reader->find($request, $resource, $id);
        return response()->json($result['status'] === 200 ? ['success'=>true,'message'=>"{$resource} retrieved from PostgreSQL",'data'=>$result['row'],'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']] : ['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $safety = str_contains($resource,'critical') || str_contains($resource,'result') || str_contains($resource,'reference');
        $message = $safety ? 'Laboratory clinical rules, result services, and verification sources are unavailable; no result or critical decision is presented.' : "{$resource} {$action} requires the configured laboratory service and applicable authorization.";
        return response()->json(['success'=>false,'message'=>$message,'code'=>$safety?'LABORATORY_CLINICAL_RULES_UNAVAILABLE':'LABORATORY_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
