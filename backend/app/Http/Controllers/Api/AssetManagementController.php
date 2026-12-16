<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 22 boundary. Asset, safety, maintenance, facility and accounting facts are never fabricated. */
class AssetManagementController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a configured tenant-scoped asset, biomedical, maintenance, facility, or accounting workflow. No physical asset, safety decision, work order, reading, or financial event was created.",'code'=>'ASSET_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $safety = preg_match('/equipment|biomedical|calibrat|inspection|quarantine|recall|safety|medical-gas|fire|utility|telemetry|alert/i', $resource) === 1;
        $finance = preg_match('/fixed|depreciat|capital|revaluation|impairment|disposal|reconcil|account/i', $resource) === 1;
        $code = $safety ? 'ASSET_SAFETY_VALIDATION_REQUIRED' : ($finance ? 'ASSET_FINANCE_VALIDATION_REQUIRED' : 'ASSET_WORKFLOW_NOT_CONFIGURED');
        $message = $safety ? 'Authorized biomedical/facility safety review, evidence, and segregation are required; no safety status was changed.' : ($finance ? 'Authorized fixed-asset policy, accounting scope, period controls, and approval are required; no financial event was posted.' : "{$resource} {$action} requires the configured asset workflow and applicable authorization.");
        return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'request_id'=>$request->header('X-Request-ID')],503);
    }
}
