<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phase 09 API boundary. The production medication service must supply the
 * repository, clinical knowledge sources, authorization, and transactions.
 * This controller deliberately returns empty data or an explicit unavailable
 * response rather than inventing catalog, safety, stock, or billing facts.
 */
class MedicationController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        $meta = ['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]];
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace('-',' ',$resource)).' retrieved','data'=>[],'meta'=>$meta]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires the configured medication service, clinical authorization, and transaction boundary.",'code'=>'MEDICATION_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $code = str_contains($resource, 'safety') || str_contains($resource, 'alert') ? 'MEDICATION_SAFETY_UNAVAILABLE' : 'MEDICATION_WORKFLOW_NOT_CONFIGURED';
        $message = $code === 'MEDICATION_SAFETY_UNAVAILABLE'
            ? 'Medication safety knowledge sources are unavailable; assessment is incomplete and no all-clear decision is presented.'
            : "{$resource} {$action} requires the configured medication service and applicable authorization.";
        return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'request_id'=>$request->header('X-Request-ID')],503);
    }

    public function nestedIndex(Request $request, string $id, string $resource): JsonResponse
    {
        return $this->index($request, $resource);
    }
}
