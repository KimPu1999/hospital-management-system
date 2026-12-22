<?php
namespace App\Http\Controllers\Api;

use App\Services\ClinicalReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 14 API boundary. No medication, barcode, staffing, or clinical facts are fabricated. */
class NursingController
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
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped nursing service and authorized clinical workflow. No nursing, medication, barcode, or patient record was created.",'code'=>'NURSING_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        $result = $this->reader->find($request, $resource, $id);
        return response()->json($result['status'] === 200 ? ['success'=>true,'message'=>"{$resource} retrieved from PostgreSQL",'data'=>$result['row'],'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']] : ['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = preg_match('/emar|bcma|medication|barcode|wristband|assessment|care-plan|observation|handoff|escalation|wound|discharge|patient-assignment/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$clinical?'Qualified institutional validation and connected clinical authorization are required; no medication administration, barcode verification, assignment transfer, assessment, or clinical decision was produced.':"{$resource} {$action} requires the configured nursing workflow and applicable authorization.",'code'=>$clinical?'CLINICAL_VALIDATION_REQUIRED':'NURSING_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
