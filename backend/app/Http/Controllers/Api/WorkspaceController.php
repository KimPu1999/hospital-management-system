<?php

namespace App\Http\Controllers\Api;

use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function overview(Request $request): JsonResponse
    {
        [$tenantId, $userId] = $this->context($request);
        if (! $tenantId || ! $userId) return $this->forbidden($request);
        return response()->json(['success'=>true,'message'=>'Workspace overview retrieved','data'=>[
            'tasks' => DB::table('clinical_tasks')->where('tenant_id',$tenantId)->where('assigned_to',$userId)->whereNotIn('status',['completed','cancelled'])->count(),
            'schedule_today' => DB::table('appointments')->where('tenant_id',$tenantId)->where('created_by',$userId)->whereDate('starts_at',today())->count(),
            'unread_notifications' => DB::table('notification_recipients')->where('tenant_id',$tenantId)->where('user_id',$userId)->where('status','unread')->whereNull('archived_at')->count(),
        ],'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']]);
    }

    public function tasks(Request $request): JsonResponse
    {
        [$tenantId, $userId] = $this->context($request);
        if (! $tenantId || ! $userId) return $this->forbidden($request);
        $rows = DB::table('clinical_tasks')->where('tenant_id',$tenantId)->where('assigned_to',$userId)->orderByRaw('due_at IS NULL, due_at')->paginate(min(max($request->integer('per_page',25),1),100));
        return response()->json(['success'=>true,'message'=>'Workspace tasks retrieved','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }

    public function schedule(Request $request): JsonResponse
    {
        [$tenantId, $userId] = $this->context($request);
        if (! $tenantId || ! $userId) return $this->forbidden($request);
        $rows = DB::table('appointments')->where('tenant_id',$tenantId)->where('created_by',$userId)->where('starts_at','>=',now())->orderBy('starts_at')->limit(100)->get();
        return response()->json(['success'=>true,'message'=>'Workspace schedule retrieved','data'=>$rows,'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']]);
    }

    public function activity(Request $request): JsonResponse
    {
        [$tenantId, $userId] = $this->context($request);
        if (! $tenantId || ! $userId) return $this->forbidden($request);
        $rows = DB::table('audit_logs')->where('tenant_id',$tenantId)->where('actor_id',$userId)->orderByDesc('created_at')->limit(100)->get(['id','action','resource_type','resource_id','created_at']);
        return response()->json(['success'=>true,'message'=>'Workspace activity retrieved','data'=>$rows,'meta'=>['request_id'=>$request->header('X-Request-ID'),'source'=>'postgresql']]);
    }

    public function updateTask(Request $request, string $id): JsonResponse
    {
        [$tenantId, $userId] = $this->context($request);
        if (! $tenantId || ! $userId) return $this->forbidden($request);
        $status = $request->validate(['status'=>['required','in:open,in_progress,completed,cancelled']])['status'];
        $changed = DB::table('clinical_tasks')->where('id',$id)->where('tenant_id',$tenantId)->where('assigned_to',$userId)->update(['status'=>$status,'completed_at'=>$status === 'completed' ? now() : null]);
        if (! $changed) return response()->json(['success'=>false,'message'=>'Task not found or not assigned to the current user','code'=>'NOT_FOUND'],404);
        return response()->json(['success'=>true,'message'=>'Workspace task updated','data'=>DB::table('clinical_tasks')->where('id',$id)->first(),'meta'=>['request_id'=>$request->header('X-Request-ID')] ]);
    }

    private function context(Request $request): array { return [$this->tenantContext->id($request), optional($request->user())->getAuthIdentifier()]; }
    private function forbidden(Request $request): JsonResponse { return response()->json(['success'=>false,'message'=>'Authenticated tenant context is required','code'=>'TENANT_CONTEXT_REQUIRED','meta'=>['request_id'=>$request->header('X-Request-ID')]],403); }
}
