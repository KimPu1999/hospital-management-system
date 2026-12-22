<?php
namespace App\Http\Controllers\Api;

use App\Models\Practitioner;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchedulingController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $tenant = $this->tenantContext->id($request);
        if (!$tenant) return $this->error('Authorized tenant context is required.', 'TENANT_CONTEXT_REQUIRED', 403, $request);
        $perPage = min(max($request->integer('per_page', 25), 1), 100);
        if ($resource === 'practitioners') {
            $query = Practitioner::where('tenant_id', $tenant)->orderBy('english_full_name');
            if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
            if ($request->filled('search')) $query->where(fn ($q) => $q->where('doctor_code', 'ilike', '%'.$request->string('search')->toString().'%')->orWhere('english_full_name', 'ilike', '%'.$request->string('search')->toString().'%')->orWhere('myanmar_full_name', 'ilike', '%'.$request->string('search')->toString().'%'));
            $rows = $query->paginate($perPage);
        } elseif ($resource === 'practitioner-schedules') $rows = DB::table('practitioner_schedules')->where('tenant_id', $tenant)->orderBy('weekday')->orderBy('starts_at')->paginate($perPage);
        elseif ($resource === 'queues') $rows = DB::table('queue_definitions')->where('tenant_id', $tenant)->orderByDesc('queue_date')->paginate($perPage);
        else return response()->json(['success'=>true,'message'=>ucfirst($resource).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
        return response()->json(['success'=>true,'message'=>ucfirst($resource).' retrieved','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $tenant = $this->tenantContext->id($request);
        if (!$tenant) return $this->error('Authorized tenant context is required.', 'TENANT_CONTEXT_REQUIRED', 403, $request);
        if (!$this->staffAllowed($request, $tenant)) return $this->error('Hospital staff authorization is required.', 'STAFF_AUTHORIZATION_REQUIRED', 403, $request);
        if ($resource === 'practitioners') {
            $data = $request->validate(['doctor_code'=>'required|string|max:80','professional_title'=>'nullable|string|max:80','english_full_name'=>'required|string|max:200','myanmar_full_name'=>'nullable|string|max:200','biography'=>'nullable|string','employment_type'=>'nullable|string|max:30','status'=>'nullable|in:pending,active,suspended,archived','preferred_language'=>'nullable|string|max:10','primary_hospital_id'=>'nullable|uuid','primary_department_id'=>'nullable|uuid']);
            $doctor = DB::transaction(fn () => Practitioner::create($data + ['id'=>Str::uuid(),'tenant_id'=>$tenant,'status'=>$data['status'] ?? 'pending','employment_type'=>$data['employment_type'] ?? 'full_time']));
            return response()->json(['success'=>true,'message'=>'Practitioner registered','data'=>$doctor],201);
        }
        if ($resource === 'practitioner-schedules') {
            $data = $request->validate(['practitioner_id'=>'required|uuid','hospital_id'=>'required|uuid','branch_id'=>'nullable|uuid','department_id'=>'nullable|uuid','weekday'=>'required|integer|between:0,6','starts_at'=>'required|date_format:H:i','ends_at'=>'required|date_format:H:i|after:starts_at','appointment_duration_minutes'=>'nullable|integer|min:5|max:480','buffer_minutes'=>'nullable|integer|min:0|max:120','max_capacity'=>'nullable|integer|min:1','effective_from'=>'nullable|date','effective_to'=>'nullable|date|after_or_equal:effective_from']);
            if (!Practitioner::where('tenant_id',$tenant)->whereKey($data['practitioner_id'])->where('status','active')->exists()) return $this->error('Practitioner is not active in the authorized tenant.','TENANT_SCOPE_VIOLATION',422,$request);
            if (!$this->hospitalGraphIsValid($tenant, $data)) return $this->error('The schedule references a hospital, branch or department outside the authorized context.','RELATIONSHIP_INVALID',422,$request);
            $id=Str::uuid(); DB::table('practitioner_schedules')->insert(['id'=>$id,'tenant_id'=>$tenant]+$data+['status'=>'active']);
            return response()->json(['success'=>true,'message'=>'Practitioner schedule created','data'=>DB::table('practitioner_schedules')->where('id',$id)->first()],201);
        }
        if ($resource === 'queues') {
            $data = $request->validate(['hospital_id'=>'required|uuid','branch_id'=>'nullable|uuid','department_id'=>'nullable|uuid','service_id'=>'nullable|uuid','practitioner_id'=>'nullable|uuid','queue_date'=>'required|date','prefix'=>'required|string|max:12']);
            if (!$this->hospitalGraphIsValid($tenant, $data)) return $this->error('The queue references a hospital, branch or department outside the authorized context.','RELATIONSHIP_INVALID',422,$request);
            if (!empty($data['practitioner_id']) && !Practitioner::where('tenant_id',$tenant)->whereKey($data['practitioner_id'])->where('status','active')->exists()) return $this->error('Practitioner is not active in the authorized tenant.','TENANT_SCOPE_VIOLATION',422,$request);
            $queue=DB::transaction(function() use($tenant,$data){$id=Str::uuid(); DB::table('queue_definitions')->insert(['id'=>$id,'tenant_id'=>$tenant]+$data+['status'=>'open']); DB::table('queue_sequences')->insert(['queue_id'=>$id,'current_value'=>0]); return DB::table('queue_definitions')->where('id',$id)->first();});
            return response()->json(['success'=>true,'message'=>'Queue opened','data'=>$queue],201);
        }
        return $this->error("{$resource} requires the configured scheduling domain service.",'SCHEDULING_SERVICE_NOT_CONFIGURED',503,$request);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        $tenant=$this->tenantContext->id($request); if(!$tenant) return $this->error('Authorized tenant context is required.','TENANT_CONTEXT_REQUIRED',403,$request);
        $row=$resource==='practitioners' ? Practitioner::where('tenant_id',$tenant)->find($id) : DB::table($resource==='queues'?'queue_definitions':'practitioner_schedules')->where('tenant_id',$tenant)->where('id',$id)->first();
        return $row ? response()->json(['success'=>true,'message'=>ucfirst($resource).' retrieved','data'=>$row]) : $this->error('Record not found.','NOT_FOUND',404,$request);
    }

    public function queueEntries(Request $request, string $id): JsonResponse
    {
        $tenant=$this->tenantContext->id($request); if(!$tenant) return $this->error('Authorized tenant context is required.','TENANT_CONTEXT_REQUIRED',403,$request);
        $queue = DB::table('queue_definitions')->where('tenant_id',$tenant)->where('id',$id)->first();
        if(!$queue) return $this->error('Queue not found.','NOT_FOUND',404,$request);
        if (!$this->staffAllowedForHospital($request, $tenant, (string) $queue->hospital_id)) return $this->error('Hospital staff authorization is required.', 'STAFF_AUTHORIZATION_REQUIRED', 403, $request);
        return response()->json(['success'=>true,'data'=>DB::table('queue_entries')->where('queue_id',$id)->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END")->orderBy('issued_at')->get()]);
    }

    public function issueEntry(Request $request, string $id): JsonResponse
    {
        $tenant=$this->tenantContext->id($request); if(!$tenant) return $this->error('Authorized tenant context is required.','TENANT_CONTEXT_REQUIRED',403,$request);
        $data=$request->validate(['patient_id'=>'required|uuid','appointment_id'=>'nullable|uuid','priority'=>'nullable|in:standard,high,urgent']);
        $entry=DB::transaction(function() use($tenant,$id,$data,$request){$queue=DB::table('queue_definitions')->where('tenant_id',$tenant)->where('id',$id)->lockForUpdate()->first(); if(!$queue||$queue->status!=='open') abort(404,'Queue is not open'); if(!$this->staffAllowedForHospital($request, $tenant, (string) $queue->hospital_id)) abort(403,'Hospital staff authorization is required.'); if(!DB::table('patients')->where('tenant_id',$tenant)->where('id',$data['patient_id'])->whereNotIn('status',['archived','deceased'])->exists()) abort(422,'Patient is outside the authorized tenant'); if(!empty($data['appointment_id']) && !DB::table('appointments')->where('tenant_id',$tenant)->where('id',$data['appointment_id'])->where('patient_id',$data['patient_id'])->where('hospital_id',$queue->hospital_id)->when($queue->branch_id,fn($q,$branch)=>$q->where('branch_id',$branch))->exists()) abort(422,'Appointment is outside the authorized queue context'); DB::table('queue_sequences')->where('queue_id',$id)->lockForUpdate()->increment('current_value'); $number=DB::table('queue_sequences')->where('queue_id',$id)->value('current_value'); $token=$queue->prefix.str_pad((string)$number,3,'0',STR_PAD_LEFT); $entryId=Str::uuid(); DB::table('queue_entries')->insert(['id'=>$entryId,'queue_id'=>$id,'patient_id'=>$data['patient_id'],'appointment_id'=>$data['appointment_id']??null,'token_display'=>$token,'priority'=>$data['priority']??'standard','status'=>'waiting','issued_at'=>now()]); return DB::table('queue_entries')->where('id',$entryId)->first();});
        return response()->json(['success'=>true,'message'=>'Queue token issued','data'=>$entry],201);
    }

    public function callNext(Request $request, string $id): JsonResponse
    {
        $tenant=$this->tenantContext->id($request); if(!$tenant) return $this->error('Authorized tenant context is required.','TENANT_CONTEXT_REQUIRED',403,$request);
        $entry=DB::transaction(function() use($tenant,$id,$request){$queue=DB::table('queue_definitions')->where('tenant_id',$tenant)->where('id',$id)->lockForUpdate()->first(); if(!$queue) abort(404,'Queue not found'); if(!$this->staffAllowedForHospital($request, $tenant, (string) $queue->hospital_id)) abort(403,'Hospital staff authorization is required.'); $row=DB::table('queue_entries')->where('queue_id',$id)->where('status','waiting')->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END")->orderBy('issued_at')->lockForUpdate()->first(); if(!$row)return null; DB::table('queue_entries')->where('id',$row->id)->update(['status'=>'called','called_at'=>now()]); DB::table('queue_status_history')->insert(['id'=>Str::uuid(),'queue_entry_id'=>$row->id,'previous_status'=>'waiting','new_status'=>'called','changed_by'=>optional($request->user())->getAuthIdentifier(),'created_at'=>now()]); return DB::table('queue_entries')->where('id',$row->id)->first();});
        return $entry ? response()->json(['success'=>true,'message'=>'Next queue entry called','data'=>$entry]) : $this->error('No waiting entries are available.','QUEUE_EMPTY',404,$request);
    }

    private function hospitalGraphIsValid(string $tenant, array $data): bool
    {
        if (!DB::table('hospitals')->where('tenant_id',$tenant)->where('id',$data['hospital_id'])->exists()) return false;
        if (!empty($data['branch_id']) && !DB::table('branches')->where('tenant_id',$tenant)->where('hospital_id',$data['hospital_id'])->where('id',$data['branch_id'])->exists()) return false;
        if (!empty($data['department_id']) && !DB::table('departments')->where('tenant_id',$tenant)->where('hospital_id',$data['hospital_id'])->where('id',$data['department_id'])->when($data['branch_id'] ?? null,fn($q,$branch)=>$q->where('branch_id',$branch))->exists()) return false;
        if (!empty($data['service_id']) && !DB::table('hospital_services')->where('tenant_id',$tenant)->where('hospital_id',$data['hospital_id'])->where('id',$data['service_id'])->when($data['branch_id'] ?? null,fn($q,$branch)=>$q->where('branch_id',$branch))->where('availability_status','active')->exists()) return false;
        return true;
    }

    private function staffAllowed(Request $request, string $tenant): bool
    {
        return DB::table('user_role_assignments as a')->join('roles as r','r.id','=','a.role_id')->where('a.user_id',$request->user()->getAuthIdentifier())->where(function($q) use ($tenant) {$q->where('a.tenant_id',$tenant)->orWhere(fn($global)=>$global->whereNull('a.tenant_id')->whereRaw('lower(r.name) = ?', ['platform_administrator']));})->whereRaw("lower(r.name) not in (?, ?, ?)", ['patient','patient portal','portal patient'])->exists();
    }

    private function staffAllowedForHospital(Request $request, string $tenant, string $hospital): bool
    {
        if (!$this->staffAllowed($request, $tenant)) return false;
        return DB::table('user_role_assignments as a')->join('roles as r','r.id','=','a.role_id')->where('a.user_id',$request->user()->getAuthIdentifier())->where(function($q) use ($tenant,$hospital) {$q->where(fn($scoped)=>$scoped->where('a.tenant_id',$tenant)->where(function($scope) use ($hospital) {$scope->where('a.hospital_id',$hospital)->orWhereNull('a.hospital_id');}))->orWhere(fn($global)=>$global->whereNull('a.tenant_id')->whereRaw('lower(r.name) = ?', ['platform_administrator']));})->whereRaw("lower(r.name) not in (?, ?, ?)", ['patient','patient portal','portal patient'])->exists();
    }

    private function error(string $message,string $code,int $status,Request $request): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
}
