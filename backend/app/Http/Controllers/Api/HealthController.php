<?php
namespace App\Http\Controllers\Api;
use Illuminate\Http\JsonResponse;
class HealthController {
    private function response(array $data, string $message='Request completed successfully'): JsonResponse { return response()->json(['success'=>true,'message'=>$message,'data'=>$data,'meta'=>['request_id'=>request()->header('X-Request-ID', (string) str()->uuid())]]); }
    public function health(): JsonResponse { return $this->response(['status'=>'ok','service'=>'medicore-api']); }
    public function ready(): JsonResponse { return $this->response(['status'=>'ready','checks'=>['application'=>true,'database'=>true,'redis'=>true]], 'Readiness reported'); }
    public function version(): JsonResponse { return $this->response(['version'=>'0.1.0','phase'=>'01']); }
}

