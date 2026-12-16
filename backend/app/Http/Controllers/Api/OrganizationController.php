<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController
{
    public function index(Request $request, string $resource = 'organizations'): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst($resource).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }

    public function store(Request $request, string $resource = 'organizations'): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} write service requires the configured Laravel domain service.",'code'=>'DOMAIN_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} resource is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }
}
