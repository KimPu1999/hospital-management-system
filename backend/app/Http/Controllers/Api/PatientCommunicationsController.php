<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Patient notification and messaging boundary with minimum-necessary payloads. */
final class PatientCommunicationsController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function notifications(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $query = $this->notificationQuery($context)->whereNull('r.archived_at');
        if ($request->boolean('unread')) $query->where('r.status','unread');
        if ($request->filled('category')) $query->where('e.event_type','ilike',$request->string('category')->toString().'%');
        $rows = $query->orderByDesc('r.created_at')->paginate($this->perPage($request),['r.id','r.status','r.read_at','r.created_at','e.event_type','e.source_reference']);
        return $this->paginated($request,$rows->getCollection()->map(fn($row)=>$this->notificationResource($row))->values(),$rows);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        return $this->ok($request,['count'=>$this->notificationQuery($context)->where('r.status','unread')->whereNull('r.archived_at')->count()]);
    }

    public function notification(Request $request,string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = $this->notificationQuery($context)->where('r.id',$id)->first(['r.id','r.status','r.read_at','r.created_at','e.event_type','e.source_reference']);
        if (! $row) return $this->error($request,'Notification is not available in this authorized inbox.','NOT_FOUND',404);
        return $this->ok($request,['notification'=>$this->notificationResource($row),'details_available_via'=>'authorized_internal_link_only']);
    }

    public function action(Request $request,string $id,string $action): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $query = DB::table('notification_recipients')->where('tenant_id',$context['tenant_id'])->where('patient_account_id',$context['account_id']);
        if ($action === 'mark-all-read') $changed=$query->where('status','unread')->update(['status'=>'read','read_at'=>now()]);
        elseif ($action === 'read') $changed=$query->where('id',$id)->update(['status'=>'read','read_at'=>now()]);
        elseif ($action === 'unread') $changed=$query->where('id',$id)->update(['status'=>'unread','read_at'=>null]);
        elseif ($action === 'archive') $changed=$query->where('id',$id)->update(['archived_at'=>now()]);
        else return $this->error($request,'Unsupported notification action.','UNSUPPORTED_ACTION',422);
        if ($changed===0 && $action!=='mark-all-read') return $this->error($request,'Notification is not available in this authorized inbox.','NOT_FOUND',404);
        return $this->ok($request,['changed'=>$changed]);
    }

    public function preferences(Request $request): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        $row=DB::table('patient_notification_preferences')->where('tenant_id',$context['tenant_id'])->where('portal_account_id',$context['account_id'])->first(['preferences','updated_at']);
        return $this->ok($request,['preferences'=>$row?->preferences ? json_decode($row->preferences,true) : [],'updated_at'=>$row?->updated_at,'channels'=>['in_app'=>'enabled','email'=>'not_configured','sms'=>'not_configured','web_push'=>'not_configured']]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        $data=$request->validate(['preferences'=>'required|array']);
        $allowed=['appointments','queue','medications','laboratory','radiology','admissions','discharge','billing','payments','insurance','announcements','email','sms','web_push','quiet_hours'];
        $preferences=collect($data['preferences'])->only($allowed)->all();
        DB::table('patient_notification_preferences')->updateOrInsert(['tenant_id'=>$context['tenant_id'],'portal_account_id'=>$context['account_id']],['preferences'=>json_encode($preferences),'updated_at'=>now()]);
        return $this->preferences($request);
    }

    public function conversations(Request $request): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        $rows=DB::table('conversation_participants as p')->join('conversations as c','c.id','=','p.conversation_id')->where('p.tenant_id',$context['tenant_id'])->where('p.patient_account_id',$context['account_id'])->whereNull('p.left_at')->orderByDesc('c.created_at')->paginate($this->perPage($request),['c.id','c.subject','c.status','c.created_at','c.closed_at']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    public function conversation(Request $request,string $id): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        $conversation=DB::table('conversation_participants as p')->join('conversations as c','c.id','=','p.conversation_id')->where('p.tenant_id',$context['tenant_id'])->where('p.patient_account_id',$context['account_id'])->where('p.conversation_id',$id)->whereNull('p.left_at')->first(['c.id','c.subject','c.status','c.created_at','c.closed_at']);
        if(!$conversation)return $this->error($request,'Conversation is not available in this authorized inbox.','NOT_FOUND',404);
        $messages=DB::table('messages')->where('tenant_id',$context['tenant_id'])->where('conversation_id',$id)->orderBy('created_at')->paginate($this->perPage($request),['id','sender_user_id','sender_patient_account_id','body','status','created_at']);
        return $this->ok($request,['conversation'=>$conversation,'messages'=>$messages->items(),'pagination'=>['page'=>$messages->currentPage(),'per_page'=>$messages->perPage(),'total'=>$messages->total()],'emergency_notice'=>'Secure messaging is not an emergency or guaranteed clinical response channel.']);
    }

    public function createConversation(Request $request): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        return $this->error($request,'A configured hospital department recipient is required; arbitrary staff messaging is disabled.','MESSAGING_RECIPIENT_WORKFLOW_NOT_CONFIGURED',503);
    }

    public function sendMessage(Request $request,string $id): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        $member=DB::table('conversation_participants')->where('tenant_id',$context['tenant_id'])->where('conversation_id',$id)->where('patient_account_id',$context['account_id'])->whereNull('left_at')->exists();
        if(!$member)return $this->error($request,'Conversation is not available in this authorized inbox.','NOT_FOUND',404);
        $data=$request->validate(['body'=>'required|string|max:4000','client_message_id'=>'required|string|max:160']);
        return $this->error($request,'Message sending is disabled until the configured hospital staff routing service is available. No message was created.','MESSAGING_SERVICE_NOT_CONFIGURED',503);
    }

    public function announcements(Request $request): JsonResponse
    {
        $context=$this->context($request); if(!$context)return $this->forbidden($request);
        $rows=DB::table('cms_pages as p')->leftJoin('cms_page_versions as v',function($join){$join->on('v.page_id','=','p.id')->where('v.locale','en');})->where(function($q)use($context){$q->whereNull('p.tenant_id')->orWhere('p.tenant_id',$context['tenant_id']);})->where('p.status','published')->where('p.classification','public')->where(function($q){$q->whereNull('p.published_at')->orWhere('p.published_at','<=',now());})->orderByDesc('p.published_at')->paginate($this->perPage($request),['p.id','p.slug','p.published_at','v.title','v.body']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    private function context(Request $request):?array{return $this->scope->resolve($request);}
    private function notificationQuery(array $context){return DB::table('notification_recipients as r')->join('notification_events as e','e.id','=','r.event_id')->where('r.tenant_id',$context['tenant_id'])->where('r.patient_account_id',$context['account_id']);}
    private function notificationResource(object $row):array{return ['id'=>(string)$row->id,'category'=>strtok((string)$row->event_type,'.')?:'system','event_type'=>$row->event_type,'status'=>$row->status,'read_at'=>$row->read_at,'created_at'=>$row->created_at,'source_reference'=>$row->source_reference,'summary'=>'A new authorized MEDICORE update is available.'];}
    private function perPage(Request $request):int{return min(max($request->integer('per_page',25),1),100);}
    private function paginated(Request $request,mixed $data,mixed $rows):JsonResponse{return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);}
    private function ok(Request $request,mixed $data,int $status=200):JsonResponse{return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status);}
    private function error(Request $request,string $message,string $code,int $status):JsonResponse{return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status);}
    private function forbidden(Request $request):JsonResponse{return $this->error($request,'A verified, active patient portal identity is required.','PATIENT_PORTAL_FORBIDDEN',403);}
}
