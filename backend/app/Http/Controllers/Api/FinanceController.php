<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 20 boundary. No journal, balance, statement or accounting result is fabricated. */
class FinanceController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped accounting service and authorized financial workflow. No account, journal, balance, statement, reconciliation, payment, or posting was created.",'code'=>'ACCOUNTING_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $sensitive = preg_match('/journal|ledger|balance|statement|period|opening|event|posting|payment|bank|reconciliation|budget|allocation|currency|tax|intercompany|consolidation|close|invoice|payable|receivable|report|account/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$sensitive?'A configured accounting engine, valid period, balanced journal, authorized legal entity, segregation of duties, and reconciliation are required; no financial result, statement, approval, posting, or closing decision was produced.':"{$resource} {$action} requires the configured finance workflow and applicable authorization.",'code'=>$sensitive?'ACCOUNTING_VALIDATION_REQUIRED':'ACCOUNTING_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
