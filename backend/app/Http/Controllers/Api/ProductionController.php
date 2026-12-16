<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 29 boundary. Deployment APIs report evidence; they never execute remote commands. */
class ProductionController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'status_semantics'=>'prepared, provisioned, verified, blocked and approved are distinct','pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} {$action} is an approval/evidence workflow only. No deployment command, migration, rollback, infrastructure change, DNS change or production activation was executed.",'code'=>'PRODUCTION_APPROVAL_REQUIRED','request_id'=>$request->header('X-Request-ID')],503);
    }
}
