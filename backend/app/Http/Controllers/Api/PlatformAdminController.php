<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        if ($resource === 'dashboard') return $this->overview($request);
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

    public function overview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $end = now();
        $start = $request->filled('from') ? $this->date($request->string('from')->toString(), $end->copy()->subDays(29)) : $end->copy()->subDays(29);
        if ($request->filled('to')) $end = $this->date($request->string('to')->toString(), $end);
        if ($start->greaterThanOrEqualTo($end)) return $this->error('The dashboard date range must have an end after its start.', 'INVALID_DATE_RANGE', 422, $request);
        $metrics = [
            'organizations' => $this->countMetric('organizations', 'organizations', '/organizations'),
            'tenants' => $this->tenantMetrics(),
            'hospitals' => $this->countMetric('hospitals', 'hospitals', '/hospitals'),
            'branches' => $this->countMetric('branches', 'branches', null),
            'departments' => $this->countMetric('departments', 'departments', null),
            'subscriptions' => $this->subscriptionMetrics(),
            'onboarding' => $this->onboardingMetrics(),
            'support' => $this->supportMetrics(),
            'security' => $this->securityMetrics(),
        ];
        $activities = Schema::hasTable('audit_logs')
            ? DB::table('audit_logs')->orderByDesc('created_at')->limit(8)->get(['id','action','resource_type','resource_id','created_at'])
            : collect();
        return response()->json(['success'=>true,'data'=>[
            'metrics'=>$metrics,
            'recent_activities'=>$activities,
            'data_freshness'=>['generated_at'=>now()->toISOString(),'timezone'=>'UTC','source'=>'postgresql'],
            'widget_availability'=>[
                'financial'=>['status'=>'not_available','reason'=>'No authoritative SaaS billing ledger is configured.'],
                'module_adoption'=>['status'=>'not_available','reason'=>'No privacy-preserving usage telemetry table is configured.'],
                'system_health'=>['status'=>'not_verified','reason'=>'Health probes require a configured monitoring workflow.'],
            ],
        ],'meta'=>['scope'=>'platform','from'=>$start->toISOString(),'to'=>$end->toISOString(),'timezone'=>'Asia/Yangon','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function workspaceOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $activities = Schema::hasTable('audit_logs')
            ? DB::table('audit_logs')->where('actor_id', optional($request->user())->getAuthIdentifier())->orderByDesc('created_at')->limit(10)->get(['id','action','resource_type','resource_id','created_at'])
            : collect();
        return response()->json(['success'=>true,'data'=>[
            'tasks'=>['status'=>'not_available','reason'=>'Platform ordinary task persistence is not configured.'],
            'approvals'=>['status'=>'not_available','reason'=>'No platform approval assignment source is configured.'],
            'schedule'=>['status'=>'not_available','reason'=>'No platform schedule source is configured.'],
            'recent_activity'=>$activities,
            'quick_actions'=>[
                ['label'=>'Create organization','href'=>'/organizations'],
                ['label'=>'Register hospital','href'=>'/hospitals'],
                ['label'=>'Review tenants','href'=>'/tenants'],
                ['label'=>'Review applications','href'=>'/tenant-applications'],
            ],
        ],'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID')]]);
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
        return [];
    }

    private function countMetric(string $table, string $label, ?string $href): array
    {
        if (!Schema::hasTable($table)) return ['status'=>'not_available','label'=>$label,'reason'=>"{$table} table is not configured."];
        return ['status'=>'available','label'=>$label,'value'=>(int)DB::table($table)->count(),'href'=>$href];
    }

    private function tenantMetrics(): array
    {
        if (!Schema::hasTable('tenants')) return ['status'=>'not_available','reason'=>'tenants table is not configured.'];
        $base = DB::table('tenants');
        $metric = ['status'=>'available','total'=>(int)$base->count(),'active'=>(int)$base->where('is_active',true)->count()];
        if (in_array('status', Schema::getColumnListing('tenants'), true)) {
            $metric['by_status'] = $base->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status');
        }
        return $metric + ['href'=>'/tenants'];
    }

    private function subscriptionMetrics(): array
    {
        if (!Schema::hasTable('tenant_subscriptions')) return ['status'=>'not_available','reason'=>'No authoritative subscription table is configured.'];
        return ['status'=>'available','by_status'=>DB::table('tenant_subscriptions')->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status'),'href'=>'/tenants','note'=>'Counts only; MRR/ARR require a versioned billing ledger.'];
    }

    private function onboardingMetrics(): array
    {
        $table = Schema::hasTable('onboarding_requests') ? 'onboarding_requests' : (Schema::hasTable('tenant_applications') ? 'tenant_applications' : null);
        if (!$table) return ['status'=>'not_available','reason'=>'No onboarding workflow table is configured.'];
        return ['status'=>'available','by_status'=>DB::table($table)->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status'),'source'=>$table];
    }

    private function supportMetrics(): array
    {
        if (!Schema::hasTable('support_tickets')) return ['status'=>'not_available','reason'=>'Support ticket service is not configured.'];
        return ['status'=>'available','by_status'=>DB::table('support_tickets')->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status')];
    }

    private function securityMetrics(): array
    {
        if (!Schema::hasTable('security_events')) return ['status'=>'not_available','reason'=>'Security event table is not configured.'];
        return ['status'=>'available','last_24_hours'=>(int)DB::table('security_events')->whereIn('outcome',['failure','denied'])->where('created_at','>=',now()->subDay())->count()];
    }

    private function date(string $value, $fallback)
    {
        try { return \Carbon\CarbonImmutable::parse($value); } catch (\Throwable) { return $fallback; }
    }

    private function authorized(Request $request): bool { $user=$request->user(); return $user && DB::table('user_role_assignments as ura')->join('roles as r','r.id','=','ura.role_id')->where('ura.user_id',$user->getAuthIdentifier())->where('r.name','platform_administrator')->exists(); }
    private function exists(string $table, mixed $id): bool { return is_string($id) && preg_match('/^[0-9a-fA-F-]{36}$/',$id) && DB::table($table)->where('id',$id)->exists(); }
    private function columns(string $table): array { return DB::getSchemaBuilder()->getColumnListing($table); }
    private function rows(Request $request, $query): JsonResponse { $p=$query->paginate(min(max($request->integer('per_page',25),1),100)); return response()->json(['success'=>true,'data'=>$p->items(),'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$p->currentPage(),'per_page'=>$p->perPage(),'total'=>$p->total(),'last_page'=>$p->lastPage()]]]); }
    private function audit(Request $request,string $action,string $type,string $id): void { DB::table('audit_logs')->insert(['id'=>Str::uuid(),'actor_id'=>optional($request->user())->getAuthIdentifier(),'action'=>$action,'resource_type'=>$type,'resource_id'=>$id,'request_id'=>$request->header('X-Request-ID'),'metadata'=>json_encode(['scope'=>'platform']),'created_at'=>now()]); }
    private function forbidden(Request $request): JsonResponse { return $this->error('Platform administrator authorization is required.','PLATFORM_ACCESS_FORBIDDEN',403,$request); }
    private function error(string $message,string $code,int $status,Request $request): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
}
