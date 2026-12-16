<?php
namespace App\Http\Controllers\Api;

use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Phase 25 boundary. Delivery, clinical alerts, conversations and published content are never fabricated. */
class CommunicationsController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        if ($resource === 'notifications' || $resource === 'notifications/unread-count') return $this->notifications($request, $resource);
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
        if ($resource === 'notifications') return $this->notificationAction($request, $id, $action);
        $clinical = preg_match('/clinical-alert|escalation|conversation|message/i',$resource) === 1;
        $public = preg_match('/cms|public|knowledge|faq|media/i',$resource) === 1;
        $message = $clinical ? 'Clinical privilege, responsible-care relationship, minimum-necessary scope and audit evidence are required; no communication or alert state changed.' : ($public ? 'Content classification, sanitization, approval and publication authorization are required; no content was published or changed.' : "{$resource} {$action} requires the configured communication workflow and authorization.");
        return response()->json(['success'=>false,'message'=>$message,'code'=>$clinical?'CLINICAL_COMMUNICATION_AUTHORIZATION_REQUIRED':($public?'CONTENT_APPROVAL_REQUIRED':'COMMUNICATION_WORKFLOW_NOT_CONFIGURED'),'request_id'=>$request->header('X-Request-ID')],503);
    }

    private function notifications(Request $request, string $resource): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        $userId = optional($request->user())->getAuthIdentifier();
        if ($tenantId === null || $userId === null) return response()->json(['success'=>false,'message'=>'Authenticated tenant context is required','code'=>'TENANT_CONTEXT_REQUIRED','meta'=>['request_id'=>$request->header('X-Request-ID')]],403);
        $query = DB::table('notification_recipients as r')->join('notification_events as e', 'e.id', '=', 'r.event_id')->where('r.tenant_id', $tenantId)->where('r.user_id', $userId)->whereNull('r.archived_at');
        if ($resource === 'notifications/unread-count') return response()->json(['success'=>true,'message'=>'Unread notification count retrieved','data'=>['count' => (clone $query)->where('r.status', 'unread')->count()],'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
        $rows = $query->orderByDesc('r.created_at')->limit(min(max($request->integer('per_page', 25), 1), 100))->get(['r.id','r.status','r.read_at','r.acknowledged_at','r.created_at','e.event_type','e.source_reference']);
        return response()->json(['success'=>true,'message'=>'Notifications retrieved','data'=>$rows,'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']]);
    }

    private function notificationAction(Request $request, string $id, string $action): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        $userId = optional($request->user())->getAuthIdentifier();
        if ($tenantId === null || $userId === null) return response()->json(['success'=>false,'message'=>'Authenticated tenant context is required','code'=>'TENANT_CONTEXT_REQUIRED'],403);
        $query = DB::table('notification_recipients')->where('tenant_id', $tenantId)->where('user_id', $userId);
        if ($action === 'mark-all-read') $changed = $query->where('status', 'unread')->update(['status'=>'read','read_at'=>now()]);
        elseif ($action === 'read') $changed = $query->where('id', $id)->update(['status'=>'read','read_at'=>now()]);
        elseif ($action === 'archive') $changed = $query->where('id', $id)->update(['archived_at'=>now()]);
        else return response()->json(['success'=>false,'message'=>'Unsupported notification action','code'=>'UNSUPPORTED_ACTION'],422);
        if ($changed === 0 && $action !== 'mark-all-read') return response()->json(['success'=>false,'message'=>'Notification not found','code'=>'NOT_FOUND'],404);
        return response()->json(['success'=>true,'message'=>'Notification updated','data'=>['changed'=>$changed],'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
    }
    public function publicIndex(Request $request, string $resource, ?string $id = null, ?string $provider = null): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>"Published {$resource} only; unpublished, restricted and internal content is excluded.",'data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
}
