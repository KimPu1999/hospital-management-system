<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlatformAdminController
{
    private array $definitions = [
        'tenants' => ['table' => 'tenants', 'fields' => ['name','slug','is_active','status'], 'required' => ['name','slug']],
        'organizations' => ['table' => 'organizations', 'fields' => ['tenant_id','name'], 'required' => ['tenant_id','name']],
        'hospitals' => ['table' => 'hospitals', 'fields' => ['tenant_id','organization_id','name','code'], 'required' => ['tenant_id','name','code']],
        'branches' => ['table' => 'branches', 'fields' => ['tenant_id','hospital_id','name','code'], 'required' => ['tenant_id','hospital_id','name','code']],
        'tenant-applications' => ['table' => 'tenant_applications', 'fields' => [], 'required' => []],
    ];

    public function index(Request $request, string $resource): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if ($resource === 'dashboard') return response()->json(['success'=>true,'data'=>$this->dashboard(),'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID')]]);
        if ($resource === 'security-events') return $this->rows($request, DB::table('security_events')->orderByDesc('created_at'));
        if ($resource === 'audit-logs') return $this->rows($request, DB::table('audit_logs')->orderByDesc('created_at'));
        $definition = $this->definitions[$resource] ?? null;
        if (!$definition) return $this->error('Platform resource is not configured.', 'PLATFORM_RESOURCE_NOT_CONFIGURED', 404, $request);
        $query = DB::table($definition['table'])->orderByDesc('created_at');
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $columns=$this->columns($definition['table']); $query->where(function($q) use ($columns,$term) { foreach (['name','slug','code','legal_name','display_name','contact_email'] as $column) if (in_array($column,$columns,true)) $q->orWhere($column,'ilike',$term); }); }
        if ($request->filled('status') && in_array('status', $this->columns($definition['table']), true)) $query->where('status',$request->string('status')->toString());
        return $this->rows($request, $query);
    }

    public function search(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $term = trim((string) $request->string('q'));
        if ($term === '') return response()->json(['success' => true, 'data' => []]);
        $needle = '%'.$term.'%'; $results = collect();
        foreach ([['tenants','Tenant','name','/tenants'],['organizations','Organization','name','/organizations'],['hospitals','Hospital','name','/hospitals'],['branches','Branch','name',null]] as [$table,$type,$column,$href]) {
            $rows = DB::table($table)->where($column, 'ilike', $needle)->limit(8)->get(['id', $column]);
            foreach ($rows as $row) $results->push(['id' => $row->id, 'type' => $type, 'label' => $row->{$column}, 'href' => $href]);
        }
        return response()->json(['success' => true, 'data' => $results->take(25)->values(), 'meta' => ['scope' => 'platform', 'request_id' => $request->header('X-Request-ID')]]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null;
        if (!$definition) return $this->error('Platform resource is not configured.', 'PLATFORM_RESOURCE_NOT_CONFIGURED', 404, $request);
        $data=$request->only($definition['fields']);
        foreach($definition['required'] as $field) if(!array_key_exists($field,$data)||$data[$field]==='') return $this->error("The {$field} field is required.",'VALIDATION_ERROR',422,$request);
        if ($resource === 'organizations' && !$this->exists('tenants', $data['tenant_id'])) return $this->error('Tenant does not exist.','REFERENCE_NOT_FOUND',422,$request);
        if ($resource === 'hospitals' && (!$this->exists('tenants',$data['tenant_id']) || (isset($data['organization_id']) && !$this->exists('organizations',$data['organization_id'])))) return $this->error('Organization context is invalid.','REFERENCE_NOT_FOUND',422,$request);
        if ($resource === 'branches' && (!$this->exists('tenants',$data['tenant_id']) || !$this->exists('hospitals',$data['hospital_id']))) return $this->error('Hospital context is invalid.','REFERENCE_NOT_FOUND',422,$request);
        try { $id=(string)Str::uuid(); DB::transaction(fn()=>DB::table($definition['table'])->insert(['id'=>$id]+$data)); $this->audit($request,'platform.create',$resource,$id); return response()->json(['success'=>true,'message'=>ucfirst($resource).' created','data'=>DB::table($definition['table'])->where('id',$id)->first()],201); }
        catch (\Illuminate\Database\QueryException $e) { return $this->error(str_contains(strtolower($e->getMessage()),'unique')?'A duplicate platform identifier already exists.':'The platform record could not be created.',str_contains(strtolower($e->getMessage()),'unique')?'DUPLICATE_RECORD':'DATABASE_VALIDATION_ERROR',409,$request); }
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null; if(!$definition) return $this->error('Platform resource is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',404,$request);
        $row=DB::table($definition['table'])->where('id',$id)->first(); return $row ? response()->json(['success'=>true,'data'=>$row]) : $this->error('Record not found.','NOT_FOUND',404,$request);
    }

    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null;
        if (!$definition) return $this->error('Platform resource is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',404,$request);
        $allowed = match ($resource) {
            'tenants' => ['name','slug','is_active','status'],
            'organizations' => ['name'],
            'hospitals' => ['organization_id','name','code'],
            'branches' => ['hospital_id','name','code'],
            default => [],
        };
        $data=$request->only($allowed);
        if ($data===[]) return $this->error('No editable fields were supplied.','VALIDATION_ERROR',422,$request);
        if (array_key_exists('organization_id',$data) && $data['organization_id']!==null && !$this->exists('organizations',$data['organization_id'])) return $this->error('Organization context is invalid.','REFERENCE_NOT_FOUND',422,$request);
        if (array_key_exists('hospital_id',$data) && !$this->exists('hospitals',$data['hospital_id'])) return $this->error('Hospital context is invalid.','REFERENCE_NOT_FOUND',422,$request);
        try {
            $updated=DB::table($definition['table'])->where('id',$id)->update(array_merge($data,['updated_at'=>now()]));
            if (!$updated) return $this->error('Record not found.','NOT_FOUND',404,$request);
            $this->audit($request,'platform.update',$resource,$id);
            return response()->json(['success'=>true,'message'=>ucfirst($resource).' updated','data'=>DB::table($definition['table'])->where('id',$id)->first()]);
        } catch (Illuminate\Database\QueryException $e) {
            return $this->error(str_contains(strtolower($e->getMessage()),'unique')?'A duplicate platform identifier already exists.':'The platform record could not be updated.',str_contains(strtolower($e->getMessage()),'unique')?'DUPLICATE_RECORD':'DATABASE_VALIDATION_ERROR',409,$request);
        }
    }

    private function dashboard(): array
    {
        return ['total_tenants'=>(int)DB::table('tenants')->count(),'active_tenants'=>(int)DB::table('tenants')->where('is_active',true)->count(),'pending_tenants'=>(int)DB::table('tenants')->whereIn('status',['pending','onboarding'])->count(),'suspended_tenants'=>(int)DB::table('tenants')->where('status','suspended')->count(),'organizations'=>(int)DB::table('organizations')->count(),'hospitals'=>(int)DB::table('hospitals')->count(),'branches'=>(int)DB::table('branches')->count(),'active_subscriptions'=>(int)DB::table('tenant_subscriptions')->where('status','active')->count(),'trial_subscriptions'=>(int)DB::table('tenant_subscriptions')->where('status','trial')->count(),'pending_applications'=>(int)DB::table('tenant_applications')->whereIn('status',['submitted','under_review'])->count(),'open_support_tickets'=>(int)DB::table('support_tickets')->whereIn('status',['open','pending','in_progress'])->count(),'active_incidents'=>(int)DB::table('reliability_incidents')->whereIn('status',['open','investigating'])->count(),'security_alerts'=>(int)DB::table('security_events')->whereIn('outcome',['failure','denied'])->where('created_at','>=',now()->subDay())->count()];
    }

    private function authorized(Request $request): bool { $user=$request->user(); return $user && DB::table('user_role_assignments as ura')->join('roles as r','r.id','=','ura.role_id')->where('ura.user_id',$user->getAuthIdentifier())->where('r.name','platform_administrator')->exists(); }
    private function exists(string $table, mixed $id): bool { return is_string($id) && preg_match('/^[0-9a-fA-F-]{36}$/',$id) && DB::table($table)->where('id',$id)->exists(); }
    private function columns(string $table): array { return DB::getSchemaBuilder()->getColumnListing($table); }
    private function rows(Request $request, $query): JsonResponse { $p=$query->paginate(min(max($request->integer('per_page',25),1),100)); return response()->json(['success'=>true,'data'=>$p->items(),'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$p->currentPage(),'per_page'=>$p->perPage(),'total'=>$p->total(),'last_page'=>$p->lastPage()]]]); }
    private function audit(Request $request,string $action,string $type,string $id): void { DB::table('audit_logs')->insert(['id'=>Str::uuid(),'actor_id'=>optional($request->user())->getAuthIdentifier(),'action'=>$action,'resource_type'=>$type,'resource_id'=>$id,'request_id'=>$request->header('X-Request-ID'),'metadata'=>json_encode(['scope'=>'platform']),'created_at'=>now()]); }
    private function forbidden(Request $request): JsonResponse { return $this->error('Platform administrator authorization is required.','PLATFORM_ACCESS_FORBIDDEN',403,$request); }
    private function error(string $message,string $code,int $status,Request $request): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
}
