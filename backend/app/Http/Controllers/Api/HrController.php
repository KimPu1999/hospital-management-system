<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\EnterpriseReadService;

/** Phase 21 boundary. Employee, attendance, roster and payroll facts are not fabricated. */
class HrController
{
    public function __construct(private readonly EnterpriseReadService $reader) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        if (in_array($resource, ['hr/dashboard', 'hr/attendance/dashboard', 'hr/payroll/dashboard'], true)) {
            $result = $this->reader->dashboard($request, 'hr');
            return $result['status'] === 200 ? response()->json(['success'=>true,'data'=>$result['data'],'meta'=>['source'=>'postgresql','request_id'=>$request->header('X-Request-ID')]]) : response()->json(['success'=>false,'message'=>$result['message'],'code'=>$result['code']], $result['status']);
        }
        $result = $this->reader->paginate($request, $resource);
        if ($result['status'] !== 200) return response()->json(['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
        $rows = $result['rows'];
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql','pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        $result = $this->reader->create($request, $resource);
        return $result['status'] === 201 ? response()->json(['success'=>true,'message'=>"{$resource} created",'data'=>$result['row']], 201) : response()->json(['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        $result = $this->reader->find($request, $resource, $id);
        return response()->json($result['status'] === 200 ? ['success'=>true,'message'=>"{$resource} retrieved",'data'=>$result['row'],'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']] : ['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $sensitive = preg_match('/employee|attendance|roster|shift|leave|overtime|payroll|salary|payslip|loan|benefit|bank|financial|approval|transfer|promotion|offboarding/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$sensitive?'Authorized HR policy, employee scope, attendance evidence, payroll calculation, approval segregation, and accounting integration are required; no workforce, salary, payroll, or financial decision was produced.':"{$resource} {$action} requires the configured HR workflow and applicable authorization.",'code'=>$sensitive?'HR_VALIDATION_REQUIRED':'HR_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
