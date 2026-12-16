<?php
namespace App\Http\Controllers\Api;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
class HealthController {
    private function response(array $data, string $message='Request completed successfully'): JsonResponse { return response()->json(['success'=>true,'message'=>$message,'data'=>$data,'meta'=>['request_id'=>request()->header('X-Request-ID', (string) str()->uuid())]]); }
    public function health(): JsonResponse { return $this->response(['status'=>'ok','service'=>'medicore-api']); }
    public function ready(): JsonResponse {
        $database = false;
        try { DB::select('select 1'); $database = true; } catch (\Throwable $exception) { report($exception); }
        $ready = $database;
        return response()->json([
            'success' => $ready,
            'message' => $ready ? 'Readiness reported' : 'Database is not ready',
            'data' => ['status' => $ready ? 'ready' : 'not_ready', 'checks' => ['application' => true, 'database' => $database, 'redis' => 'not_checked']],
            'meta' => ['request_id' => request()->header('X-Request-ID', (string) str()->uuid())],
        ], $ready ? 200 : 503);
    }
    public function version(): JsonResponse { return $this->response(['version'=>'0.1.0','phase'=>'01']); }
}

