<?php
declare(strict_types=1);

// Phase 01 bootstrap endpoint. Laravel is the target runtime; this fallback keeps
// health and local API smoke tests useful before Composer dependencies are installed.
$requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8));
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$json = static function (array $body, int $status = 200) use ($requestId): never {
    http_response_code($status); header('Content-Type: application/json');
    header('X-Request-ID: '.$requestId); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit;
};
$ok = static fn(array $data = [], string $message = 'Request completed successfully') => $json(['success'=>true,'message'=>$message,'data'=>$data,'meta'=>['request_id'=>$requestId]]);

if ($method === 'GET' && $path === '/api/v1/health') $ok(['status'=>'ok','service'=>'medicore-api','runtime'=>'php-fallback','laravel_booted'=>false]);
if ($method === 'GET' && $path === '/api/v1/ready') $json(['success'=>false,'message'=>'Application readiness is blocked: Laravel runtime, PostgreSQL and Redis are not verified.','code'=>'APPLICATION_NOT_READY','data'=>['status'=>'not_ready','runtime'=>'php-fallback','laravel_booted'=>false,'checks'=>['application'=>false,'database'=>false,'redis'=>false]],'meta'=>['request_id'=>$requestId]],503);
if ($method === 'GET' && $path === '/api/v1/version') $ok(['version'=>'0.1.0','phase'=>'01']);
if ($method === 'GET' && $path === '/api/v1/context') $ok(['tenant'=>null,'hospital'=>null,'branch'=>null]);
if ($method === 'GET' && $path === '/api/v1/auth/me') $json(['success'=>false,'message'=>'Unauthenticated','code'=>'UNAUTHENTICATED','request_id'=>$requestId],401);
if ($method === 'POST' && $path === '/api/v1/auth/login') $json(['success'=>false,'message'=>'Authentication service requires the Laravel runtime and configured database','code'=>'AUTH_NOT_CONFIGURED','request_id'=>$requestId],503);
$json(['success'=>false,'message'=>'Route not found','code'=>'NOT_FOUND','request_id'=>$requestId],404);

