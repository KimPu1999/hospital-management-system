<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\EnterpriseReadService;

/** Phase 19 boundary. Payments, claims, balances and financial postings are not fabricated. */
class RevenueCycleController
{
    public function __construct(private readonly EnterpriseReadService $reader) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $result = $this->reader->paginate($request, $resource);
        if ($result['status'] !== 200) return response()->json(['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
        $rows = $result['rows'];
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql','pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped revenue-cycle service and authorized financial workflow. No charge, invoice, payment, receipt, refund, claim, approval, balance, or accounting posting was created.",'code'=>'REVENUE_CYCLE_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        $result = $this->reader->find($request, $resource, $id);
        return response()->json($result['status'] === 200 ? ['success'=>true,'message'=>"{$resource} retrieved",'data'=>$result['row'],'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']] : ['success'=>false,'message'=>$result['message'],'code'=>$result['code'],'request_id'=>$request->header('X-Request-ID')], $result['status']);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $financial = preg_match('/billing|charge|invoice|payment|receipt|refund|credit|deposit|cashier|insurance|claim|authorization|adjudication|denial|appeal|settlement|corporate|receivable|write-off|reconciliation|pricing/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$financial?'Authorized financial services, exact-decimal calculation, idempotency, segregation of duties, and reconciliation are required; no payment, claim, approval, balance, refund, or accounting decision was produced.':"{$resource} {$action} requires the configured revenue-cycle workflow and applicable authorization.",'code'=>$financial?'FINANCIAL_VALIDATION_REQUIRED':'REVENUE_CYCLE_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
