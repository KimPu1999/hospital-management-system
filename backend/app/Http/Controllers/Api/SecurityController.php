<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityController
{
    public function overview(Request $request): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>'Security overview retrieved','data'=>['tenant_id'=>$request->attributes->get('tenant_id'),'metrics'=>[],'notice'=>'Security metrics require the configured PostgreSQL security tables.'], 'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
    }

    public function events(Request $request): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>'Security events retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>1,'per_page'=>25,'total'=>0]]]);
    }

    public function policies(Request $request): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>'Security policy retrieved','data'=>['mfa_required_for_admins'=>true,'mfa_required_for_clinical'=>true,'source'=>'tenant policy'], 'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
    }
}
