<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 25 boundary. Delivery, clinical alerts, conversations and published content are never fabricated. */
class CommunicationsController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires configured tenant-scoped communication, support, CMS, provider or clinical alert services. No message, notification, delivery, complaint, support ticket or content was created.",'code'=>'COMMUNICATION_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} is not available or is not authorized for this context.",'code'=>'COMMUNICATION_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = preg_match('/clinical-alert|escalation|conversation|message/i',$resource) === 1;
        $public = preg_match('/cms|public|knowledge|faq|media/i',$resource) === 1;
        $message = $clinical ? 'Clinical privilege, responsible-care relationship, minimum-necessary scope and audit evidence are required; no communication or alert state changed.' : ($public ? 'Content classification, sanitization, approval and publication authorization are required; no content was published or changed.' : "{$resource} {$action} requires the configured communication workflow and authorization.");
        return response()->json(['success'=>false,'message'=>$message,'code'=>$clinical?'CLINICAL_COMMUNICATION_AUTHORIZATION_REQUIRED':($public?'CONTENT_APPROVAL_REQUIRED':'COMMUNICATION_WORKFLOW_NOT_CONFIGURED'),'request_id'=>$request->header('X-Request-ID')],503);
    }
    public function publicIndex(Request $request, string $resource, ?string $id = null, ?string $provider = null): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>"Published {$resource} only; unpublished, restricted and internal content is excluded.",'data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
}
