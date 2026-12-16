<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 18 boundary. Stock balances and financial postings are not fabricated. */
class SupplyChainController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured, tenant-scoped supply-chain service and authorized workflow. No inventory balance, ledger entry, procurement, supplier approval, receipt, or financial posting was created.",'code'=>'SUPPLY_CHAIN_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $safety = preg_match('/inventory|stock|lot|serial|ledger|receipt|issue|transfer|count|adjust|quarantine|recall|cold|invoice|purchase|supplier|requisition|order|return|valuation|cost|barcode/i', $resource) === 1;
        return response()->json(['success'=>false,'message'=>$safety?'Authorized transactional inventory, quality, procurement, and accounting services are required; no stock movement, balance, approval, receipt, recall, valuation, or financial decision was produced.':"{$resource} {$action} requires the configured supply-chain workflow and applicable authorization.",'code'=>$safety?'INVENTORY_VALIDATION_REQUIRED':'SUPPLY_CHAIN_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
