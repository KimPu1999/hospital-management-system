<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController
{
    public function index(Request $request): JsonResponse
    {
        return $this->empty($request, 'Patients', true);
    }

    public function search(Request $request): JsonResponse
    {
        return $this->empty($request, 'Patient search', true);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>'Patient registration requires the configured MPI domain service.','code'=>'MPI_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function temporaryRegistration(Request $request): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>'Temporary registration requires the configured MPI domain service.','code'=>'MPI_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>'Patient not found','code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    private function empty(Request $request, string $message, bool $paginated=false): JsonResponse
    {
        $meta=['request_id'=>$request->header('X-Request-ID')];if($paginated)$meta['pagination']=['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0];
        return response()->json(['success'=>true,'message'=>$message.' retrieved','data'=>[],'meta'=>$meta]);
    }
}
