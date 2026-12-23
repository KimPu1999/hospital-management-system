<?php

namespace App\Http\Controllers\Api;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PlatformAdminController
{
    private array $definitions = [
        'tenants' => ['table' => 'tenants', 'fields' => ['name','slug','is_active','status'], 'required' => ['name','slug']],
        'organizations' => ['table' => 'organizations', 'fields' => ['tenant_id','name'], 'required' => ['tenant_id','name']],
        'hospitals' => ['table' => 'hospitals', 'fields' => ['tenant_id','organization_id','name','code'], 'required' => ['tenant_id','name','code']],
        'branches' => ['table' => 'branches', 'fields' => ['tenant_id','hospital_id','name','code'], 'required' => ['tenant_id','hospital_id','name','code']],
        'departments' => ['table' => 'departments', 'fields' => ['tenant_id','hospital_id','branch_id','parent_department_id','code','name','status'], 'required' => ['tenant_id','hospital_id','code','name']],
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
        if (!Schema::hasTable($definition['table'])) return $this->error('The platform resource table is not configured.', 'PLATFORM_RESOURCE_NOT_CONFIGURED', 503, $request);
        $query = DB::table($definition['table'])->orderByDesc('created_at');
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $columns=$this->columns($definition['table']); $query->where(function($q) use ($columns,$term) { foreach (['name','slug','code','legal_name','display_name','contact_email'] as $column) if (in_array($column,$columns,true)) $q->orWhere($column,'ilike',$term); }); }
        if ($request->filled('status') && in_array('status', $this->columns($definition['table']), true)) $query->where('status',$request->string('status')->toString());
        $allowedSort = ['name','code','status','created_at','updated_at'];
        $sort = $request->string('sort','created_at')->toString();
        if (in_array($sort, $allowedSort, true) && in_array($sort, $this->columns($definition['table']), true)) $query->reorder($sort, strtolower($request->string('direction','desc')->toString()) === 'asc' ? 'asc' : 'desc');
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

    public function supportOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $countByStatus = function (string $table): array {
            if (!Schema::hasTable($table)) return [];
            return DB::table($table)->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count', 'status')->map(fn ($value) => (int) $value)->all();
        };
        $hasTickets = Schema::hasTable('support_tickets');
        $hasRecipients = Schema::hasTable('notification_recipients');
        $hasArticles = Schema::hasTable('knowledge_base_articles');
        return response()->json(['success'=>true,'data'=>[
            'tickets'=>['status'=>$hasTickets?'available':'not_available','total'=>$hasTickets?(int)DB::table('support_tickets')->count():null,'by_status'=>$countByStatus('support_tickets'),'by_priority'=>$hasTickets?DB::table('support_tickets')->select('priority',DB::raw('count(*) as count'))->groupBy('priority')->pluck('count','priority')->map(fn ($value)=>(int)$value)->all():[],'reason'=>$hasTickets?null:'The support ticket table is not configured.'],
            'notifications'=>['status'=>$hasRecipients?'available':'not_available','total'=>$hasRecipients?(int)DB::table('notification_recipients')->count():null,'unread'=>$hasRecipients?(int)DB::table('notification_recipients')->where('status','unread')->count():null,'reason'=>$hasRecipients?'Counts are platform-wide and exclude notification bodies.':'The notification recipient table is not configured.'],
            'knowledge_base'=>['status'=>$hasArticles?'available':'not_available','total'=>$hasArticles?(int)DB::table('knowledge_base_articles')->count():null,'by_status'=>$countByStatus('knowledge_base_articles'),'reason'=>$hasArticles?'Article counts only; public/restricted publication remains workflow-controlled.':'The knowledge base article table is not configured.'],
            'sla'=>['status'=>'not_available','reason'=>'No versioned SLA policy, business calendar, pause rule or escalation service is configured.'],
            'realtime'=>['status'=>'not_verified','reason'=>'No Reverb health probe or subscribed platform channel is configured.'],
            'email_delivery'=>['status'=>'not_available','reason'=>'No authoritative provider delivery ledger is configured.'],
            'announcements'=>['status'=>'not_available','reason'=>'No platform announcement audience, scheduling or acknowledgment service is configured.'],
            'maintenance'=>['status'=>'not_available','reason'=>'No maintenance notice calendar or continuity workflow is configured.'],
        ],'meta'=>['scope'=>'platform','source'=>'postgresql_schema_guarded_counts','request_id'=>$request->header('X-Request-ID')] ]);
    }

    public function supportTickets(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('support_tickets')) return $this->error('Support ticket table is not configured.', 'SUPPORT_TICKETS_NOT_CONFIGURED', 503, $request);
        $query = DB::table('support_tickets as t')->leftJoin('users as u', 'u.id', '=', 't.requester_user_id')->select(['t.id','t.tenant_id','t.category','t.subject','t.status','t.priority','t.created_at','t.closed_at','u.name as requester_name','u.email as requester_email']);
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $query->where(fn($q)=>$q->where('t.subject','ilike',$term)->orWhere('t.category','ilike',$term)->orWhere('t.status','ilike',$term)->orWhere('t.priority','ilike',$term)->orWhere('u.name','ilike',$term)->orWhere('u.email','ilike',$term)); }
        foreach (['status','priority','category','tenant_id'] as $filter) if ($request->filled($filter)) $query->where('t.'.$filter, $request->string($filter)->toString());
        $sort=$request->string('sort','created_at')->toString(); if (!in_array($sort,['created_at','status','priority','category'],true)) $sort='created_at';
        return $this->rows($request, $query->orderBy('t.'.$sort, strtolower($request->string('direction','desc')->toString())==='asc'?'asc':'desc'));
    }

    public function supportTicket(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('support_tickets')) return $this->error('Support ticket table is not configured.', 'SUPPORT_TICKETS_NOT_CONFIGURED', 503, $request);
        $ticket=DB::table('support_tickets as t')->leftJoin('users as u','u.id','=','t.requester_user_id')->where('t.id',$id)->first(['t.id','t.tenant_id','t.category','t.subject','t.status','t.priority','t.created_at','t.closed_at','u.name as requester_name','u.email as requester_email']);
        if (!$ticket) return $this->error('Support ticket not found.','SUPPORT_TICKET_NOT_FOUND',404,$request);
        $messages=Schema::hasTable('support_ticket_messages') ? DB::table('support_ticket_messages')->where('ticket_id',$id)->orderBy('created_at')->get(['id','visibility','body','created_at'])->map(fn($message)=>['id'=>$message->id,'visibility'=>$message->visibility,'body'=>$message->body,'created_at'=>$message->created_at]) : collect();
        $history=Schema::hasTable('patient_support_ticket_status_history') ? DB::table('patient_support_ticket_status_history')->where('ticket_id',$id)->orderBy('created_at')->get(['id','previous_status','new_status','reason','created_at']) : collect();
        $audit=Schema::hasTable('audit_logs') ? DB::table('audit_logs')->where('resource_id',$id)->orderByDesc('created_at')->limit(50)->get(['id','actor_id','action','created_at']) : collect();
        return response()->json(['success'=>true,'data'=>['ticket'=>$ticket,'messages'=>$messages,'history'=>$history,'audit'=>$audit,'capabilities'=>['assignment'=>false,'status_change'=>false,'reply'=>false,'internal_note'=>false,'attachments'=>false]],'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function systemOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $now = microtime(true);
        $database = ['status'=>'unavailable','latency_ms'=>null,'reason'=>'PostgreSQL probe failed.'];
        try { DB::select('select 1'); $database = ['status'=>'healthy','latency_ms'=>round((microtime(true)-$now)*1000,2),'source'=>'postgresql select 1']; }
        catch (\Throwable $exception) { report($exception); }
        $now = microtime(true);
        $redis = ['status'=>'unavailable','latency_ms'=>null,'reason'=>'Redis probe failed.'];
        try { $pong = Redis::connection('default')->ping(); $redis = ['status'=>$pong !== false?'healthy':'unavailable','latency_ms'=>round((microtime(true)-$now)*1000,2),'source'=>'redis ping']; }
        catch (\Throwable $exception) { report($exception); }

        $queueConnection = (string) config('queue.default', 'unknown');
        $queue = ['status'=>'not_configured','connection'=>$queueConnection,'pending'=>null,'failed'=>null,'reason'=>'Queue depth is not exposed for the configured driver.'];
        if ($queueConnection === 'database' && Schema::hasTable('jobs')) {
            $queue = ['status'=>'healthy','connection'=>$queueConnection,'pending'=>(int)DB::table('jobs')->whereNull('reserved_at')->where('available_at','<=',now()->timestamp)->count(),'failed'=>Schema::hasTable('failed_jobs')?(int)DB::table('failed_jobs')->count():null,'source'=>'postgresql queue tables'];
        }
        $root = base_path();
        $diskTotal = @disk_total_space($root); $diskFree = @disk_free_space($root);
        $host = ['status'=>'not_available','load_average'=>null,'disk'=>['total_bytes'=>null,'free_bytes'=>null,'used_percent'=>null],'reason'=>'Host metrics are not collected by an independent collector.'];
        if (function_exists('sys_getloadavg') || ($diskTotal !== false && $diskFree !== false)) {
            $usedPercent = ($diskTotal > 0 && $diskFree !== false) ? round((1-($diskFree/$diskTotal))*100,2) : null;
            $host = ['status'=>'available','load_average'=>function_exists('sys_getloadavg')?array_map(fn($value)=>round((float)$value,2),sys_getloadavg()):null,'disk'=>['total_bytes'=>$diskTotal===false?null:$diskTotal,'free_bytes'=>$diskFree===false?null:$diskFree,'used_percent'=>$usedPercent],'reason'=>'Native host readings; not a replacement for independent production monitoring.'];
        }
        $services = [
            ['id'=>'medicore-api','name'=>'Laravel API','type'=>'application','criticality'=>'required','status'=>'healthy','source'=>'authenticated platform request'],
            ['id'=>'postgresql','name'=>'PostgreSQL','type'=>'database','criticality'=>'required'] + $database,
            ['id'=>'redis','name'=>'Redis','type'=>'cache/queue','criticality'=>'required'] + $redis,
            ['id'=>'queue','name'=>'Queue workers','type'=>'background-processing','criticality'=>'required'] + $queue,
            ['id'=>'scheduler','name'=>'Laravel scheduler','type'=>'background-processing','criticality'=>'required','status'=>'not_configured','reason'=>'No scheduler heartbeat source is configured.'],
            ['id'=>'reverb','name'=>'Laravel Reverb','type'=>'realtime','criticality'=>'optional','status'=>'not_verified','reason'=>'No WebSocket handshake or synthetic event probe was executed.'],
            ['id'=>'storage','name'=>'Private storage','type'=>'object-storage','criticality'=>'optional','status'=>'not_verified','driver'=>(string)config('filesystems.default','unknown'),'reason'=>'No isolated storage probe was executed.'],
        ];
        $history = Schema::hasTable('service_health_snapshots')
            ? DB::table('service_health_snapshots')->orderByDesc('checked_at')->limit(20)->get(['service','status','latency_ms','checked_at'])
            : collect();
        $critical = collect($services)->where('criticality','required')->pluck('status');
        $overall = $critical->contains('unavailable') ? 'unavailable' : ($critical->contains(fn($status)=>in_array($status,['not_configured','not_verified','stale'],true)) ? 'degraded' : 'healthy');
        return response()->json(['success'=>true,'data'=>[
            'status'=>$overall,
            'services'=>$services,
            'history'=>$history,
            'host'=>$host,
            'dependencies'=>['alerts'=>['status'=>'not_configured','reason'=>'No alert evaluator is configured.'],'incidents'=>['status'=>'not_configured','reason'=>'No incident workflow is configured.'],'backups'=>['status'=>'not_verified','reason'=>'Backup metadata exists, but no verified backup observation is available.']],
            'freshness'=>['status'=>'live_probe','observed_at'=>now()->toISOString(),'max_age_seconds'=>0],
            'safety'=>['mode'=>'read_only','message'=>'This overview performs bounded read-only probes. It cannot restart services, execute SQL, run shell commands, retry jobs or restore backups.'],
        ],'meta'=>['scope'=>'platform','source'=>'bounded_runtime_probes','request_id'=>$request->header('X-Request-ID')] ]);
    }

    public function securityOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $from = $request->filled('from') ? $this->date($request->string('from')->toString(), now()->subDays(29)) : now()->subDays(29);
        $to = $request->filled('to') ? $this->date($request->string('to')->toString(), now()) : now();
        if ($from->greaterThanOrEqualTo($to)) return $this->error('The security reporting period must have an end after its start.', 'INVALID_DATE_RANGE', 422, $request);
        $has = fn (string $table): bool => Schema::hasTable($table);
        $events = $has('security_events') ? DB::table('security_events')->whereBetween('created_at', [$from, $to]) : null;
        $count = fn (?object $query): ?int => $query === null ? null : (int) $query->count();
        $eventCounts = $events ? $events->select('outcome', DB::raw('count(*) as count'))->groupBy('outcome')->pluck('count','outcome')->map(fn ($value)=>(int)$value)->all() : [];
        $mfaEligible = $has('users') ? (int) DB::table('users')->where('is_active', true)->count() : null;
        $mfaEnrolled = $has('user_mfa_settings') ? (int) DB::table('user_mfa_settings')->whereNotNull('confirmed_at')->whereNull('disabled_at')->count() : null;
        $pendingPrivacy = $has('privacy_requests') ? (int) DB::table('privacy_requests')->whereNotIn('status',['fulfilled','closed','rejected'])->count() : null;
        return response()->json(['success'=>true,'data'=>[
            'reporting_period'=>['from'=>$from->toISOString(),'to'=>$to->toISOString(),'timezone'=>'UTC'],
            'events'=>['status'=>$events?'available':'not_available','total'=>$count($events),'by_outcome'=>$eventCounts,'failed_logins'=>$events?$count((clone $events)->where('event_type','login.failure')):null,'authorization_denials'=>$events?$count((clone $events)->where('outcome','denied')):null,'reason'=>$events?null:'The security event table is not configured.'],
            'sessions'=>['status'=>$has('sessions')?'available':'not_available','active'=>$has('sessions')?(int)DB::table('sessions')->whereNull('revoked_at')->where('expires_at','>',now())->count():null,'reason'=>$has('sessions')?null:'The session registry is not configured.'],
            'mfa'=>['status'=>$mfaEligible!==null&&$has('user_mfa_settings')?'available':'not_available','eligible_users'=>$mfaEligible,'enrolled_users'=>$mfaEnrolled,'enrollment_rate'=>$mfaEligible&&$mfaEnrolled!==null?round(($mfaEnrolled/$mfaEligible)*100,2):null,'reason'=>$mfaEligible!==null&&$has('user_mfa_settings')?null:'MFA denominator or settings source is not configured.'],
            'alerts'=>['status'=>$has('security_alerts')?'available':'not_available','open'=>$has('security_alerts')?(int)DB::table('security_alerts')->whereIn('status',['open','new','investigating'])->count():null,'reason'=>$has('security_alerts')?null:'Security alert table is not configured.'],
            'incidents'=>['status'=>$has('security_incidents')?'available':'not_available','open'=>$has('security_incidents')?(int)DB::table('security_incidents')->whereNotIn('status',['resolved','closed'])->count():null,'reason'=>$has('security_incidents')?null:'Security incident table is not configured.'],
            'privacy'=>['status'=>$has('privacy_requests')?'available':'not_available','pending'=>$pendingPrivacy,'legal_holds'=>$has('legal_holds')?(int)DB::table('legal_holds')->where('status','active')->count():null,'reason'=>$has('privacy_requests')?null:'Privacy request table is not configured.'],
            'audit'=>['status'=>$has('audit_logs')?'available':'not_available','records_in_period'=>$has('audit_logs')?(int)DB::table('audit_logs')->whereBetween('created_at',[$from,$to])->count():null,'integrity'=>'not_verified','reason'=>$has('audit_logs')?'Audit records are available; independent integrity verification is not configured.':'Audit log table is not configured.'],
            'encryption'=>['status'=>'not_verified','reason'=>'No evidence-producing encryption verification registry is configured.'],
            'vulnerabilities'=>['status'=>'not_configured','open'=>null,'reason'=>'No vulnerability finding registry is configured.'],
            'detection_rules'=>['status'=>'not_configured','active'=>null,'reason'=>'No versioned security detection-rule registry is configured.'],
        ],'meta'=>['scope'=>'platform','source'=>'postgresql_schema_guarded_security_counts','request_id'=>$request->header('X-Request-ID')] ]);
    }

    public function settingsOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $has = fn (string $table): bool => Schema::hasTable($table);
        $count = fn (string $table): ?int => $has($table) ? (int)DB::table($table)->count() : null;
        $status = fn (string $table, string $label): array => $has($table)
            ? ['status'=>'available','count'=>$count($table),'source'=>$table]
            : ['status'=>'not_configured','count'=>null,'reason'=>"{$label} is not configured."];
        $connectionStatuses = $has('integration_connections')
            ? DB::table('integration_connections')->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status')->map(fn($value)=>(int)$value)->all()
            : [];
        return response()->json(['success'=>true,'data'=>[
            'runtime'=>['environment'=>(string)config('app.env','unknown'),'locale'=>(string)config('app.locale','en'),'timezone'=>(string)config('app.timezone','UTC'),'currency'=>(string)env('APP_CURRENCY','MMK'),'filesystem_driver'=>(string)config('filesystems.default','unknown'),'queue_connection'=>(string)config('queue.default','unknown'),'secrets_exposed'=>false,'source'=>'Laravel bootstrap configuration metadata'],
            'settings'=>['tenant_settings'=>$status('tenant_settings','Tenant settings'),'hospital_settings'=>$status('hospital_settings','Hospital settings'),'branch_settings'=>$status('branch_settings','Branch settings'),'platform_registry'=>['status'=>'not_configured','count'=>null,'reason'=>'No typed platform settings registry is configured.'],'configuration_versions'=>['status'=>'not_configured','count'=>null,'reason'=>'No immutable configuration version service is configured.'],'approval_workflow'=>['status'=>'not_configured','count'=>null,'reason'=>'No configuration approval workflow is configured.']],
            'integrations'=>['connections'=>['status'=>$has('integration_connections')?'available':'not_configured','total'=>$count('integration_connections'),'by_status'=>$connectionStatuses,'reason'=>$has('integration_connections')?null:'Integration connection table is not configured.'],'payment_gateways'=>$status('payment_gateway_configurations','Payment gateway registry'),'webhooks'=>$status('webhook_endpoints','Webhook registry'),'fhir_mappings'=>$status('fhir_resource_mappings','FHIR resource mappings'),'pacs_connections'=>$status('pacs_connections','PACS connection registry'),'storage'=>$has('stored_files')?['status'=>'available','count'=>$count('stored_files'),'source'=>'stored_files']:['status'=>'not_verified','count'=>null,'driver'=>(string)config('filesystems.default','unknown'),'reason'=>'Storage driver is configured but no provider connection test was executed.'],'health'=>['status'=>'not_verified','reason'=>'No provider-specific connection health observations are persisted.'],'credentials'=>['status'=>'not_verified','reason'=>'Credential references/expiration metadata are not available to the settings overview.']],
            'audit'=>['status'=>$has('audit_logs')?'available':'not_configured','recent_changes'=>$has('audit_logs')?(int)DB::table('audit_logs')->where('created_at','>=',now()->subDays(30))->where('action','like','%setting%')->count():null,'reason'=>$has('audit_logs')?'Audit table is available; configuration-specific coverage is not complete.':'Audit log table is not configured.'],
            'safety'=>['mode'=>'read_only','message'=>'This overview never writes .env files, returns secrets, tests arbitrary URLs, activates providers, publishes configuration, rolls back versions or changes external systems.'],
        ],'meta'=>['scope'=>'platform','source'=>'schema_guarded_settings_and_integration_metadata','request_id'=>$request->header('X-Request-ID')] ]);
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

    public function onboardingOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('tenant_applications')) return $this->error('Onboarding application service is not configured.','ONBOARDING_NOT_CONFIGURED',503,$request);
        $counts=DB::table('tenant_applications')->select('status',DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status');
        return response()->json(['success'=>true,'data'=>[
            'total'=>(int)$counts->sum(),
            'by_status'=>$counts,
            'available_actions'=>['create_draft','edit_draft','submit_draft'],
            'unavailable'=>['document_verification','approval','provisioning','activation'],
        ],'meta'=>['scope'=>'platform','source'=>'tenant_applications','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function onboardingApplications(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('tenant_applications')) return $this->error('Onboarding application service is not configured.','ONBOARDING_NOT_CONFIGURED',503,$request);
        $query=DB::table('tenant_applications');
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $query->where(function($q) use ($term) { $q->where('display_name','ilike',$term)->orWhere('legal_name','ilike',$term)->orWhere('contact_email','ilike',$term)->orWhere('representative_email','ilike',$term); }); }
        if ($request->filled('status')) $query->where('status',$request->string('status')->toString());
        $sort=$request->string('sort','created_at')->toString(); $direction=strtolower($request->string('direction','desc')->toString())==='asc'?'asc':'desc';
        if (in_array($sort,['display_name','legal_name','status','created_at','updated_at'],true)) $query->orderBy($sort,$direction);
        return $this->rows($request,$query);
    }

    public function createOnboardingApplication(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('tenant_applications')) return $this->error('Onboarding application service is not configured.','ONBOARDING_NOT_CONFIGURED',503,$request);
        $data=$request->validate(['legal_name'=>'required|string|max:200','display_name'=>'required|string|max:200','organization_type'=>'required|string|max:60','country'=>'required|string|max:80','contact_email'=>'required|email|max:255','representative_name'=>'required|string|max:160','representative_email'=>'required|email|max:255','contact_phone'=>'nullable|string|max:40','representative_phone'=>'nullable|string|max:40','registration_number'=>'nullable|string|max:120','license_reference'=>'nullable|string|max:120','region'=>'nullable|string|max:120','city'=>'nullable|string|max:120','address'=>'nullable|string|max:1000','website'=>'nullable|url|max:255','preferred_language'=>'nullable|in:en,my','timezone'=>'nullable|string|max:64','currency'=>'nullable|string|size:3','tenant_id'=>'nullable|uuid']);
        $duplicate=DB::table('tenant_applications')->whereIn('status',['draft','submitted','under_review','additional_information_required','approved'])->where(function($q) use ($data) { $q->where('contact_email',$data['contact_email'])->orWhere('representative_email',$data['representative_email']); })->exists();
        if ($duplicate) return $this->error('An active onboarding application already exists for this contact.','DUPLICATE_APPLICATION',409,$request);
        $id=(string)Str::uuid(); DB::table('tenant_applications')->insert(array_merge($data,['id'=>$id,'status'=>'draft','created_at'=>now(),'updated_at'=>now()]));
        $this->audit($request,'onboarding.draft_created','tenant_application',$id);
        return response()->json(['success'=>true,'message'=>'Onboarding draft created','data'=>DB::table('tenant_applications')->where('id',$id)->first()],201);
    }

    public function showOnboardingApplication(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $row=Schema::hasTable('tenant_applications') ? DB::table('tenant_applications')->where('id',$id)->first() : null;
        return $row ? response()->json(['success'=>true,'data'=>$row,'meta'=>['scope'=>'platform']]) : $this->error('Onboarding application not found.','NOT_FOUND',404,$request);
    }

    public function updateOnboardingApplication(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $row=DB::table('tenant_applications')->where('id',$id)->first();
        if (!$row) return $this->error('Onboarding application not found.','NOT_FOUND',404,$request);
        if (!in_array($row->status,['draft','additional_information_required'],true)) return $this->error('Only draft or correction-requested applications can be edited.','INVALID_APPLICATION_STATE',409,$request);
        $data=$request->validate(['legal_name'=>'sometimes|required|string|max:200','display_name'=>'sometimes|required|string|max:200','organization_type'=>'sometimes|required|string|max:60','country'=>'sometimes|required|string|max:80','contact_email'=>'sometimes|required|email|max:255','representative_name'=>'sometimes|required|string|max:160','representative_email'=>'sometimes|required|email|max:255','contact_phone'=>'nullable|string|max:40','representative_phone'=>'nullable|string|max:40','registration_number'=>'nullable|string|max:120','license_reference'=>'nullable|string|max:120','region'=>'nullable|string|max:120','city'=>'nullable|string|max:120','address'=>'nullable|string|max:1000','website'=>'nullable|url|max:255','preferred_language'=>'nullable|in:en,my','timezone'=>'nullable|string|max:64','currency'=>'nullable|string|size:3']);
        if ($data===[]) return $this->error('No editable application fields were supplied.','VALIDATION_ERROR',422,$request);
        DB::table('tenant_applications')->where('id',$id)->update(array_merge($data,['updated_at'=>now()]));
        $this->audit($request,'onboarding.draft_updated','tenant_application',$id);
        return response()->json(['success'=>true,'message'=>'Onboarding draft updated','data'=>DB::table('tenant_applications')->where('id',$id)->first()]);
    }

    public function submitOnboardingApplication(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $row=DB::table('tenant_applications')->where('id',$id)->first();
        if (!$row) return $this->error('Onboarding application not found.','NOT_FOUND',404,$request);
        if (!in_array($row->status,['draft','additional_information_required'],true)) return $this->error('This application cannot be submitted from its current state.','INVALID_APPLICATION_STATE',409,$request);
        foreach (['legal_name','display_name','organization_type','country','contact_email','representative_name','representative_email'] as $field) if (blank($row->{$field})) return $this->error('Required onboarding information is incomplete.','APPLICATION_INCOMPLETE',422,$request);
        DB::table('tenant_applications')->where('id',$id)->update(['status'=>'submitted','submitted_at'=>now(),'updated_at'=>now()]);
        $this->audit($request,'onboarding.submitted','tenant_application',$id);
        return response()->json(['success'=>true,'message'=>'Onboarding application submitted for review','data'=>DB::table('tenant_applications')->where('id',$id)->first()]);
    }

    public function billingOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $subscriptions=Schema::hasTable('tenant_subscriptions') ? DB::table('tenant_subscriptions')->select('status',DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status') : collect();
        return response()->json(['success'=>true,'data'=>[
            'subscriptions'=>['status'=>Schema::hasTable('tenant_subscriptions')?'available':'not_available','by_status'=>$subscriptions],
            'plans'=>['status'=>Schema::hasTable('subscription_plans')?'available':'not_available','count'=>Schema::hasTable('subscription_plans')?(int)DB::table('subscription_plans')->count():null],
            'financial'=>['status'=>'not_available','reason'=>'No authoritative SaaS invoice, payment allocation or accounting ledger is configured.'],
            'mrr'=>['status'=>'not_available','reason'=>'Versioned recurring prices and billing intervals are not configured.'],
            'arr'=>['status'=>'not_available','reason'=>'ARR requires an approved MRR definition and price history.'],
            'currency_policy'=>['status'=>'not_configured','reason'=>'No approved currency conversion policy is configured.'],
        ],'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function subscriptionDirectory(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('tenant_subscriptions')) return $this->error('Subscription service is not configured.','SUBSCRIPTIONS_NOT_CONFIGURED',503,$request);
        $query=DB::table('tenant_subscriptions as s')->leftJoin('tenants as t','t.id','=','s.tenant_id')->leftJoin('subscription_plans as p','p.id','=','s.plan_id')->select('s.*','t.name as tenant_name','p.name as plan_name','p.code as plan_code');
        if ($request->filled('status')) $query->where('s.status',$request->string('status')->toString());
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $query->where(function($q) use ($term) { $q->where('t.name','ilike',$term)->orWhere('p.name','ilike',$term)->orWhere('p.code','ilike',$term); }); }
        return $this->rows($request,$query->orderBy('s.status')->orderBy('s.tenant_id'));
    }

    public function planDirectory(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('subscription_plans')) return $this->error('Subscription plan service is not configured.','PLANS_NOT_CONFIGURED',503,$request);
        $query=DB::table('subscription_plans');
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $query->where(function($q) use ($term) { $q->where('name','ilike',$term)->orWhere('code','ilike',$term); }); }
        if ($request->filled('active')) $query->where('is_active',$request->boolean('active'));
        $sort=$request->string('sort','name')->toString(); $direction=strtolower($request->string('direction','asc')->toString())==='desc'?'desc':'asc';
        if (in_array($sort,['name','code','is_active'],true)) $query->orderBy($sort,$direction);
        return $this->rows($request,$query);
    }

    public function createPlan(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('subscription_plans')) return $this->error('Subscription plan service is not configured.','PLANS_NOT_CONFIGURED',503,$request);
        $data=$request->validate(['code'=>'required|string|max:60|regex:/^[A-Za-z0-9._-]+$/','name'=>'required|string|max:120','limits'=>'nullable|array','entitlements'=>'nullable|array','is_active'=>'nullable|boolean']);
        $data['limits']=json_encode($data['limits'] ?? []); $data['entitlements']=json_encode($data['entitlements'] ?? []); $data['is_active']=$data['is_active'] ?? false;
        try { $id=(string)Str::uuid(); DB::table('subscription_plans')->insert(['id'=>$id]+$data); $this->audit($request,'billing.plan_created','subscription_plan',$id); return response()->json(['success'=>true,'message'=>'Subscription plan created as unpublished','data'=>DB::table('subscription_plans')->where('id',$id)->first()],201); }
        catch (\Illuminate\Database\QueryException $e) { return $this->error('A plan with this code already exists or the plan is invalid.','PLAN_CONFLICT',409,$request); }
    }

    public function showPlan(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $row=Schema::hasTable('subscription_plans') ? DB::table('subscription_plans')->where('id',$id)->first() : null;
        return $row ? response()->json(['success'=>true,'data'=>$row]) : $this->error('Subscription plan not found.','NOT_FOUND',404,$request);
    }

    public function updatePlan(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $row=DB::table('subscription_plans')->where('id',$id)->first();
        if (!$row) return $this->error('Subscription plan not found.','NOT_FOUND',404,$request);
        if ($row->is_active) return $this->error('Published plans are immutable in this environment; create a new version through the approved pricing workflow.','PUBLISHED_PLAN_IMMUTABLE',409,$request);
        $data=$request->validate(['code'=>'sometimes|required|string|max:60|regex:/^[A-Za-z0-9._-]+$/','name'=>'sometimes|required|string|max:120','limits'=>'nullable|array','entitlements'=>'nullable|array']);
        foreach (['limits','entitlements'] as $jsonField) if (array_key_exists($jsonField,$data)) $data[$jsonField]=json_encode($data[$jsonField] ?? []);
        if ($data===[]) return $this->error('No editable plan fields were supplied.','VALIDATION_ERROR',422,$request);
        try { DB::table('subscription_plans')->where('id',$id)->update($data); $this->audit($request,'billing.plan_updated','subscription_plan',$id); return response()->json(['success'=>true,'data'=>DB::table('subscription_plans')->where('id',$id)->first()]); }
        catch (\Illuminate\Database\QueryException $e) { return $this->error('A plan with this code already exists.','PLAN_CONFLICT',409,$request); }
    }

    public function planLifecycle(Request $request, string $id, string $action): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!in_array($action,['archive','restore'],true)) return $this->error('Unsupported plan action.','UNSUPPORTED_ACTION',422,$request);
        $row=DB::table('subscription_plans')->where('id',$id)->first();
        if (!$row) return $this->error('Subscription plan not found.','NOT_FOUND',404,$request);
        if ($action === 'restore') return $this->error('Plan publication requires a versioned pricing and approval workflow that is not configured.','PLAN_PUBLICATION_NOT_CONFIGURED',409,$request);
        DB::table('subscription_plans')->where('id',$id)->update(['is_active'=>false]);
        $this->audit($request,'billing.plan_'.$action,'subscription_plan',$id);
        return response()->json(['success'=>true,'message'=>'Plan '.$action.'d','data'=>DB::table('subscription_plans')->where('id',$id)->first()]);
    }

    public function moduleOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $flags=Schema::hasTable('feature_flags') ? DB::table('feature_flags')->select('enabled',DB::raw('count(*) as count'))->groupBy('enabled')->pluck('count','enabled') : collect();
        return response()->json(['success'=>true,'data'=>[
            'module_registry'=>['status'=>'not_configured','reason'=>'No authoritative modules registry table or service is configured.'],
            'entitlements'=>['status'=>'not_configured','reason'=>'No tenant module entitlement source is configured.'],
            'dependencies'=>['status'=>'not_configured','reason'=>'No module dependency registry is configured.'],
            'usage'=>['status'=>'not_available','reason'=>'No privacy-preserving module usage telemetry is configured.'],
            'feature_flags'=>['status'=>Schema::hasTable('feature_flags')?'available':'not_configured','by_enabled'=>$flags],
        ],'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function identityOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('users')) return $this->error('Identity tables are not configured.','IDENTITY_NOT_CONFIGURED',503,$request);
        $statusCounts=DB::table('users')->select('status',DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status');
        $activeMemberships=Schema::hasTable('user_tenant_memberships') ? DB::table('user_tenant_memberships as m')->join('tenants as t','t.id','=','m.tenant_id')->where('t.is_active',true)->distinct('m.user_id')->count('m.user_id') : null;
        $multiWorkspace=Schema::hasTable('user_tenant_memberships') ? DB::table('user_tenant_memberships')->select('user_id')->groupBy('user_id')->havingRaw('count(*) > 1')->count() : null;
        $platformAdmins=Schema::hasTable('user_role_assignments') && Schema::hasTable('roles') ? DB::table('user_role_assignments as a')->join('roles as r','r.id','=','a.role_id')->where('r.name','platform_administrator')->distinct('a.user_id')->count('a.user_id') : null;
        $mfaRequired=Schema::hasTable('user_mfa_settings') ? DB::table('user_mfa_settings')->where('enforcement_required',true)->count() : null;
        $mfaEnrolled=Schema::hasTable('user_mfa_settings') ? DB::table('user_mfa_settings')->whereNotNull('confirmed_at')->whereNull('disabled_at')->count() : null;
        $pendingInvitations=Schema::hasTable('user_invitations') ? DB::table('user_invitations')->where('status','pending')->where('expires_at','>',now())->count() : null;
        $recentSecurityEvents=Schema::hasTable('security_events') ? DB::table('security_events')->where('created_at','>=',now()->subDay())->count() : null;
        return response()->json(['success'=>true,'data'=>['metrics'=>[
            'total_users'=>['status'=>'available','value'=>(int)DB::table('users')->count()],
            'active_users'=>['status'=>'available','value'=>(int)DB::table('users')->where('status','active')->where('is_active',true)->count()],
            'status_counts'=>['status'=>'available','value'=>$statusCounts],
            'platform_administrators'=>$this->metricValue($platformAdmins,'user_role_assignments and roles'),
            'active_tenant_memberships'=>$this->metricValue($activeMemberships,'user_tenant_memberships and active tenants'),
            'multiple_workspaces'=>$this->metricValue($multiWorkspace,'user_tenant_memberships'),
            'mfa_required'=>$this->metricValue($mfaRequired,'user_mfa_settings'),
            'mfa_enrolled'=>$this->metricValue($mfaEnrolled,'user_mfa_settings'),
            'pending_invitations'=>$this->metricValue($pendingInvitations,'user_invitations'),
            'recent_security_events'=>$this->metricValue($recentSecurityEvents,'security_events'),
        ],'definitions'=>['active_users'=>'users with status=active and is_active=true','multiple_workspaces'=>'users with more than one tenant membership','mfa_enrolled'=>'MFA settings with confirmed_at and no disabled_at','recent_security_events'=>'security events created in the previous 24 hours']], 'meta'=>['scope'=>'platform','source'=>'postgresql','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function analyticsOverview(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $filters = $request->validate(['tenant_id'=>'nullable|uuid', 'hospital_id'=>'nullable|uuid', 'branch_id'=>'nullable|uuid']);
        $now=CarbonImmutable::now('UTC');
        try { $from=$request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString())->utc() : $now->subDays(29)->startOfDay(); $to=$request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString())->utc() : $now->endOfDay(); }
        catch (\Throwable) { return $this->error('Analytics dates must be valid ISO-8601 values.','INVALID_ANALYTICS_DATE',422,$request); }
        if ($from->greaterThan($to)) return $this->error('Analytics start date must not be after the end date.','INVALID_ANALYTICS_RANGE',422,$request);
        if ($from->diffInDays($to) > 366) return $this->error('Analytics date range cannot exceed 366 days.','ANALYTICS_RANGE_TOO_LARGE',422,$request);
        $scope = function ($query, string $table, array $columns) use ($filters): void {
            if (!empty($filters['tenant_id'])) {
                if (in_array('tenant_id', $columns, true)) $query->where($table.'.tenant_id', $filters['tenant_id']);
                elseif ($table === 'users' && Schema::hasTable('user_tenant_memberships')) $query->whereExists(fn($sub)=>$sub->select(DB::raw(1))->from('user_tenant_memberships as m')->whereColumn('m.user_id', $table.'.id')->where('m.tenant_id', $filters['tenant_id']));
            }
            if (!empty($filters['hospital_id'])) {
                if (in_array('hospital_id', $columns, true)) $query->where($table.'.hospital_id', $filters['hospital_id']);
                elseif ($table === 'hospitals') $query->where($table.'.id', $filters['hospital_id']);
                elseif ($table === 'users' && Schema::hasTable('user_role_assignments')) $query->whereExists(fn($sub)=>$sub->select(DB::raw(1))->from('user_role_assignments as a')->whereColumn('a.user_id', $table.'.id')->where('a.hospital_id', $filters['hospital_id']));
            }
            if (!empty($filters['branch_id'])) {
                if (in_array('branch_id', $columns, true)) $query->where($table.'.branch_id', $filters['branch_id']);
                elseif ($table === 'branches') $query->where($table.'.id', $filters['branch_id']);
                elseif ($table === 'users' && Schema::hasTable('user_role_assignments')) $query->whereExists(fn($sub)=>$sub->select(DB::raw(1))->from('user_role_assignments as a')->whereColumn('a.user_id', $table.'.id')->where('a.branch_id', $filters['branch_id']));
            }
        };
        $metric = function(string $table, string $label, ?string $href=null) use ($from,$to,$scope): array {
            if (!Schema::hasTable($table)) return ['status'=>'not_available','label'=>$label,'reason'=>'Source table '.$table.' is not configured.'];
            $columns=Schema::getColumnListing($table); $query=DB::table($table); $scope($query,$table,$columns); $total=(int)$query->count();
            $createdQuery=DB::table($table)->where('created_at','>=',$from)->where('created_at','<=',$to); $scope($createdQuery,$table,$columns); $created=(int)$createdQuery->count();
            $active=null; if(in_array('is_active',$columns,true)) { $activeQuery=DB::table($table)->where('is_active',true); $scope($activeQuery,$table,$columns); $active=(int)$activeQuery->count(); } elseif(in_array('status',$columns,true)) { $activeQuery=DB::table($table)->where('status','active'); $scope($activeQuery,$table,$columns); $active=(int)$activeQuery->count(); }
            return array_filter(['status'=>'available','label'=>$label,'total'=>$total,'created_in_period'=>$created,'active'=>$active,'href'=>$href],fn($v)=>$v!==null);
        };
        $statusMetric=function(string $table,string $label) use ($from,$to,$scope): array { if(!Schema::hasTable($table)) return ['status'=>'not_available','label'=>$label,'reason'=>'Source table '.$table.' is not configured.']; $columns=Schema::getColumnListing($table); if(!in_array('status',$columns,true)) return ['status'=>'not_available','label'=>$label,'reason'=>'Source table '.$table.' has no authoritative status column.']; $query=DB::table($table); $scope($query,$table,$columns); $createdQuery=DB::table($table)->whereBetween('created_at',[$from,$to]); $scope($createdQuery,$table,$columns); return ['status'=>'available','label'=>$label,'by_status'=>$query->select('status',DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status'),'created_in_period'=>(int)$createdQuery->count()]; };
        $trend=function(string $table) use($from,$to,$scope): array { if(!Schema::hasTable($table)) return []; $columns=Schema::getColumnListing($table); $rows=[]; for($day=$from->startOfDay();$day->lte($to);$day=$day->addDay()){ $next=$day->addDay(); $query=DB::table($table)->where('created_at','>=',$day)->where('created_at','<',$next); $scope($query,$table,$columns); $rows[]=['date'=>$day->toDateString(),'created'=>(int)$query->count()]; } return $rows; };
        $onboarding=$statusMetric('tenant_applications','Onboarding applications');
        $subscriptionQuery = Schema::hasTable('tenant_subscriptions') ? DB::table('tenant_subscriptions') : null;
        if ($subscriptionQuery) $scope($subscriptionQuery, 'tenant_subscriptions', Schema::getColumnListing('tenant_subscriptions'));
        $subscription=$subscriptionQuery ? ['status'=>'available','label'=>'Tenant subscriptions','by_status'=>$subscriptionQuery->select('status',DB::raw('count(*) as count'))->groupBy('status')->pluck('count','status')] : ['status'=>'not_available','label'=>'Tenant subscriptions','reason'=>'No authoritative SaaS subscription table is configured.'];
        $financial=['status'=>'not_available','reason'=>'No platform SaaS invoice/payment ledger with approved recurring-revenue definitions is configured.'];
        $usage=['status'=>'not_available','reason'=>'No privacy-preserving approved user/module activity telemetry is configured.'];
        return response()->json(['success'=>true,'data'=>['metrics'=>['organizations'=>$metric('organizations','Organizations','/organizations'),'tenants'=>$metric('tenants','Tenants','/tenants'),'hospitals'=>$metric('hospitals','Hospitals','/hospitals'),'branches'=>$metric('branches','Branches','/branches'),'departments'=>$metric('departments','Departments','/departments'),'users'=>$metric('users','Users','/users'),'patients'=>$metric('patients','Patients','/patients'),'appointments'=>$metric('appointments','Appointments','/appointments'),'onboarding'=>$onboarding,'subscriptions'=>$subscription,'saas_financials'=>$financial,'usage'=>$usage,'support'=>['status'=>'not_available','reason'=>'Support ticket analytics source is not configured.'],'system_health'=>['status'=>'not_verified','reason'=>'Historical monitoring telemetry is not configured.']], 'trends'=>['tenants'=>$trend('tenants'),'hospitals'=>$trend('hospitals')], 'definitions'=>['total'=>'Current row count in the authoritative source table.','active'=>'Rows with is_active=true or status=active where the source defines that field.','created_in_period'=>'Rows whose status or is_active field defines active state.','saas_financials'=>'SaaS recurring revenue, invoices and collections are separate from hospital patient billing and unavailable here.'], 'data_freshness'=>['status'=>'complete_for_available_metrics','generated_at'=>now()->toISOString(),'source_cutoff'=>now()->toISOString(),'timezone'=>'UTC']], 'meta'=>['scope'=>'platform','filters'=>$filters,'from'=>$from->toISOString(),'to'=>$to->toISOString(),'timezone'=>'UTC','request_id'=>$request->header('X-Request-ID')] ]);
    }

    public function userDirectory(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('users')) return $this->error('Identity tables are not configured.','IDENTITY_NOT_CONFIGURED',503,$request);
        $query=DB::table('users')->select(['users.id','users.name','users.username','users.email','users.status','users.is_active','users.email_verified_at','users.last_login_at','users.created_at','users.updated_at']);
        if ($request->filled('q')) { $term='%'.$request->string('q')->toString().'%'; $query->where(fn($q)=>$q->where('users.name','ilike',$term)->orWhere('users.email','ilike',$term)->orWhere('users.username','ilike',$term)); }
        if ($request->filled('status')) $query->where('users.status',$request->string('status')->toString());
        if ($request->filled('tenant_id') && Schema::hasTable('user_tenant_memberships')) $query->whereExists(fn($q)=>$q->select(DB::raw(1))->from('user_tenant_memberships as m')->whereColumn('m.user_id','users.id')->where('m.tenant_id',$request->string('tenant_id')->toString()));
        if ($request->filled('role') && Schema::hasTable('user_role_assignments') && Schema::hasTable('roles')) $query->whereExists(fn($q)=>$q->select(DB::raw(1))->from('user_role_assignments as a')->join('roles as r','r.id','=','a.role_id')->whereColumn('a.user_id','users.id')->where('r.name',$request->string('role')->toString()));
        if ($request->filled('mfa') && Schema::hasTable('user_mfa_settings')) { $mfa=$request->string('mfa')->toString(); $builder=fn($q)=>$q->select(DB::raw(1))->from('user_mfa_settings as m')->whereColumn('m.user_id','users.id')->whereNotNull('m.confirmed_at')->whereNull('m.disabled_at'); if ($mfa==='enrolled') $query->whereExists($builder); if ($mfa==='not_enrolled') $query->whereNotExists($builder); }
        $sort=$request->string('sort','created_at')->toString(); if (!in_array($sort,['name','email','status','last_login_at','created_at'],true)) $sort='created_at';
        $query->orderBy($sort,strtolower($request->string('direction','desc')->toString())==='asc'?'asc':'desc');
        return $this->rows($request,$query);
    }

    public function userDetails(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!$this->exists('users',$id)) return $this->error('The requested user was not found.','USER_NOT_FOUND',404,$request);
        $user=DB::table('users')->where('id',$id)->first(['id','name','username','email','status','is_active','email_verified_at','last_login_at','created_at','updated_at']);
        $memberships=Schema::hasTable('user_tenant_memberships') ? DB::table('user_tenant_memberships as m')->join('tenants as t','t.id','=','m.tenant_id')->leftJoin('roles as mr','mr.id','=','m.role_id')->where('m.user_id',$id)->get(['t.id','t.name','t.slug','t.is_active','mr.name as membership_role']) : collect();
        $roles=Schema::hasTable('user_role_assignments') && Schema::hasTable('roles') ? DB::table('user_role_assignments as a')->join('roles as r','r.id','=','a.role_id')->leftJoin('tenants as t','t.id','=','a.tenant_id')->leftJoin('hospitals as h','h.id','=','a.hospital_id')->leftJoin('branches as b','b.id','=','a.branch_id')->where('a.user_id',$id)->get(['a.id','r.id as role_id','r.name as role','a.tenant_id','t.name as tenant_name','a.hospital_id','h.name as hospital_name','a.branch_id','b.name as branch_name','a.created_at']) : collect();
        $permissions=Schema::hasTable('role_permissions') && Schema::hasTable('permissions') && Schema::hasTable('user_role_assignments') ? DB::table('permissions as p')->join('role_permissions as rp','rp.permission_id','=','p.id')->join('user_role_assignments as a','a.role_id','=','rp.role_id')->where('a.user_id',$id)->distinct()->pluck('p.name')->values() : collect();
        $mfa=Schema::hasTable('user_mfa_settings') ? DB::table('user_mfa_settings')->where('user_id',$id)->first(['method','confirmed_at','disabled_at','enforcement_required','updated_at']) : null;
        $sessions=Schema::hasTable('sessions') ? DB::table('sessions')->where('user_id',$id)->orderByDesc('last_active_at')->limit(25)->get(['ip_address','user_agent','last_active_at','expires_at','revoked_at','created_at']) : collect();
        $events=Schema::hasTable('security_events') ? DB::table('security_events')->where('subject_user_id',$id)->orderByDesc('created_at')->limit(25)->get(['id','event_type','outcome','tenant_id','created_at']) : collect();
        return response()->json(['success'=>true,'data'=>compact('user','memberships','roles','permissions','mfa','sessions','events'),'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID')]]);
    }

    public function updateUserProfile(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!$this->exists('users',$id)) return $this->error('The requested user was not found.','USER_NOT_FOUND',404,$request);
        $data=$request->validate(['name'=>'sometimes|required|string|max:160','username'=>'nullable|string|max:120|alpha_dash','locale'=>'nullable|in:en,my','timezone'=>'nullable|string|max:64']);
        if (array_key_exists('username',$data) && $data['username'] !== null && DB::table('users')->whereRaw('lower(username) = ?',[strtolower($data['username'])])->where('id','<>',$id)->exists()) return $this->error('That username is already in use.','USERNAME_ALREADY_IN_USE',409,$request);
        DB::transaction(function() use($data,$id,$request): void { $userFields=array_intersect_key($data,array_flip(['name','username'])); if($userFields) DB::table('users')->where('id',$id)->update(array_merge($userFields,['updated_at'=>now()])); $preferenceFields=array_intersect_key($data,array_flip(['locale','timezone'])); if($preferenceFields && Schema::hasTable('user_preferences')) DB::table('user_preferences')->updateOrInsert(['user_id'=>$id],array_merge($preferenceFields,['updated_at'=>now()])); $this->audit($request,'user.profile_updated','user',$id); });
        return response()->json(['success'=>true,'message'=>'User profile updated.','data'=>DB::table('users')->where('id',$id)->first(['id','name','username','email','status','is_active','email_verified_at','last_login_at','created_at','updated_at'])]);
    }

    public function featureFlagDirectory(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('feature_flags')) return $this->error('Feature flag registry is not configured.','FEATURE_FLAGS_NOT_CONFIGURED',503,$request);
        $query=DB::table('feature_flags')->leftJoin('tenants','tenants.id','=','feature_flags.tenant_id')->select('feature_flags.id','feature_flags.name','feature_flags.enabled','feature_flags.tenant_id','tenants.name as tenant_name');
        if ($request->filled('q')) $query->where('feature_flags.name','ilike','%'.$request->string('q')->toString().'%');
        if ($request->filled('enabled')) $query->where('feature_flags.enabled',$request->boolean('enabled'));
        return $this->rows($request,$query->orderBy('feature_flags.name'));
    }

    public function createFeatureFlag(Request $request): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        if (!Schema::hasTable('feature_flags')) return $this->error('Feature flag registry is not configured.','FEATURE_FLAGS_NOT_CONFIGURED',503,$request);
        $data=$request->validate(['name'=>'required|string|max:100|regex:/^[A-Za-z0-9._-]+$/','tenant_id'=>'nullable|uuid','enabled'=>'nullable|boolean']);
        if (!empty($data['tenant_id']) && !$this->exists('tenants',$data['tenant_id'])) return $this->error('Tenant does not exist.','REFERENCE_NOT_FOUND',422,$request);
        if (DB::table('feature_flags')->where('name',$data['name'])->where('tenant_id',$data['tenant_id'] ?? null)->exists()) return $this->error('A feature flag with this name already exists in the selected scope.','FEATURE_FLAG_CONFLICT',409,$request);
        $id=(string)Str::uuid(); DB::table('feature_flags')->insert(['id'=>$id,'name'=>$data['name'],'tenant_id'=>$data['tenant_id'] ?? null,'enabled'=>$data['enabled'] ?? false]);
        $this->audit($request,'feature_flag.created','feature_flag',$id);
        return response()->json(['success'=>true,'message'=>'Feature flag created disabled by default','data'=>DB::table('feature_flags')->where('id',$id)->first()],201);
    }

    public function updateFeatureFlag(Request $request, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $row=DB::table('feature_flags')->where('id',$id)->first();
        if (!$row) return $this->error('Feature flag not found.','NOT_FOUND',404,$request);
        $data=$request->validate(['enabled'=>'required|boolean']);
        DB::table('feature_flags')->where('id',$id)->update(['enabled'=>$data['enabled']]);
        $this->audit($request,'feature_flag.updated','feature_flag',$id);
        return response()->json(['success'=>true,'message'=>'Feature flag state updated','data'=>DB::table('feature_flags')->where('id',$id)->first(),'meta'=>['warning'=>'Feature flags do not grant subscription entitlements or clinical access.']]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null;
        if (!$definition) return $this->error('Platform resource is not configured.', 'PLATFORM_RESOURCE_NOT_CONFIGURED', 404, $request);
        if (!Schema::hasTable($definition['table'])) return $this->error('The platform resource table is not configured.', 'PLATFORM_RESOURCE_NOT_CONFIGURED', 503, $request);
        $data=$request->only($definition['fields']);
        $data=array_intersect_key($data,array_flip($this->columns($definition['table'])));
        foreach($definition['required'] as $field) if(!array_key_exists($field,$data)||$data[$field]==='') return $this->error("The {$field} field is required.",'VALIDATION_ERROR',422,$request);
        $relationshipError=$this->validateRelationships($resource,$data);
        if ($relationshipError) return $this->error($relationshipError,'RELATIONSHIP_INVALID',422,$request);
        try { $id=(string)Str::uuid(); DB::transaction(fn()=>DB::table($definition['table'])->insert(['id'=>$id]+$data)); $this->audit($request,'platform.create',$resource,$id); return response()->json(['success'=>true,'message'=>ucfirst($resource).' created','data'=>DB::table($definition['table'])->where('id',$id)->first()],201); }
        catch (\Illuminate\Database\QueryException $e) { return $this->error(str_contains(strtolower($e->getMessage()),'unique')?'A duplicate platform identifier already exists.':'The platform record could not be created.',str_contains(strtolower($e->getMessage()),'unique')?'DUPLICATE_RECORD':'DATABASE_VALIDATION_ERROR',409,$request); }
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null; if(!$definition) return $this->error('Platform resource is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',404,$request);
        if (!Schema::hasTable($definition['table'])) return $this->error('The platform resource table is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',503,$request);
        $row=DB::table($definition['table'])->where('id',$id)->first(); return $row ? response()->json(['success'=>true,'data'=>$row]) : $this->error('Record not found.','NOT_FOUND',404,$request);
    }

    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null;
        if (!$definition) return $this->error('Platform resource is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',404,$request);
        if (!Schema::hasTable($definition['table'])) return $this->error('The platform resource table is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',503,$request);
        $allowed = match ($resource) {
            'tenants' => ['name','slug','is_active','status'],
            'organizations' => ['name'],
            'hospitals' => ['organization_id','name','code'],
            'branches' => ['hospital_id','name','code'],
            'departments' => ['hospital_id','branch_id','parent_department_id','name','code','status'],
            default => [],
        };
        $data=$request->only($allowed);
        $data=array_intersect_key($data,array_flip($this->columns($definition['table'])));
        if ($data===[]) return $this->error('No editable fields were supplied.','VALIDATION_ERROR',422,$request);
        $existing=DB::table($definition['table'])->where('id',$id)->first();
        if (!$existing) return $this->error('Record not found.','NOT_FOUND',404,$request);
        $relationshipError=$this->validateRelationships($resource,array_merge((array)$existing,$data));
        if ($relationshipError) return $this->error($relationshipError,'RELATIONSHIP_INVALID',422,$request);
        try {
            $updated=DB::table($definition['table'])->where('id',$id)->update(array_merge($data,['updated_at'=>now()]));
            $this->audit($request,'platform.update',$resource,$id);
            return response()->json(['success'=>true,'message'=>ucfirst($resource).' updated','data'=>DB::table($definition['table'])->where('id',$id)->first()]);
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->error(str_contains(strtolower($e->getMessage()),'unique')?'A duplicate platform identifier already exists.':'The platform record could not be updated.',str_contains(strtolower($e->getMessage()),'unique')?'DUPLICATE_RECORD':'DATABASE_VALIDATION_ERROR',409,$request);
        }
    }

    public function lifecycle(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        if (!$this->authorized($request)) return $this->forbidden($request);
        $definition=$this->definitions[$resource] ?? null;
        if (!$definition || !Schema::hasTable($definition['table'])) return $this->error('Platform lifecycle resource is not configured.','PLATFORM_RESOURCE_NOT_CONFIGURED',404,$request);
        if (!in_array($action,['archive','restore'],true)) return $this->error('Unsupported lifecycle action.','UNSUPPORTED_ACTION',422,$request);
        $columns=$this->columns($definition['table']);
        $field=in_array('status',$columns,true) ? 'status' : (in_array('is_active',$columns,true) ? 'is_active' : null);
        if (!$field) return $this->error('This resource has no approved lifecycle field.','LIFECYCLE_NOT_CONFIGURED',409,$request);
        $current=DB::table($definition['table'])->where('id',$id)->first();
        if (!$current) return $this->error('Record not found.','NOT_FOUND',404,$request);
        $value=$field==='is_active' ? $action==='restore' : ($action==='archive' ? 'archived' : 'active');
        DB::table($definition['table'])->where('id',$id)->update([$field=>$value,'updated_at'=>now()]);
        $this->audit($request,'platform.'.$action,$resource,$id);
        return response()->json(['success'=>true,'message'=>ucfirst($resource).' '.$action.'d','data'=>DB::table($definition['table'])->where('id',$id)->first()]);
    }

    private function dashboard(): array
    {
        return [];
    }

    private function validateRelationships(string $resource, array $data): ?string
    {
        $tenantId=$data['tenant_id'] ?? null;
        if ($tenantId !== null && !$this->exists('tenants',$tenantId)) return 'Tenant does not exist.';
        if ($resource === 'hospitals' && !empty($data['organization_id']) && !$this->scopedExists('organizations',$data['organization_id'],$tenantId)) return 'Organization does not belong to the selected tenant.';
        if (in_array($resource,['branches','departments'],true) && !empty($data['hospital_id']) && !$this->scopedExists('hospitals',$data['hospital_id'],$tenantId)) return 'Hospital does not belong to the selected tenant.';
        if ($resource === 'departments' && !empty($data['branch_id']) && !$this->scopedExists('branches',$data['branch_id'],$tenantId)) return 'Branch does not belong to the selected tenant.';
        if ($resource === 'departments' && !empty($data['parent_department_id']) && !$this->scopedExists('departments',$data['parent_department_id'],$tenantId)) return 'Parent department does not belong to the selected tenant.';
        return null;
    }

    private function scopedExists(string $table, mixed $id, mixed $tenantId): bool
    {
        if (!$this->exists($table,$id)) return false;
        return $tenantId === null || !Schema::hasColumn($table,'tenant_id') || DB::table($table)->where('id',$id)->where('tenant_id',$tenantId)->exists();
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

    private function metricValue(?int $value, string $source): array
    {
        return $value === null ? ['status'=>'not_available','reason'=>'Required identity source is not configured: '.$source.'.'] : ['status'=>'available','value'=>$value,'source'=>$source];
    }

    private function date(string $value, $fallback)
    {
        try { return \Carbon\CarbonImmutable::parse($value); } catch (\Throwable) { return $fallback; }
    }

    private function authorized(Request $request): bool { $user=$request->user(); return $user && $user->is_active && in_array($user->status ?? 'active', ['active'], true) && DB::table('user_role_assignments as ura')->join('roles as r','r.id','=','ura.role_id')->where('ura.user_id',$user->getAuthIdentifier())->whereRaw('lower(r.name) = ?', ['platform_administrator'])->exists(); }
    private function exists(string $table, mixed $id): bool { return is_string($id) && preg_match('/^[0-9a-fA-F-]{36}$/',$id) && DB::table($table)->where('id',$id)->exists(); }
    private function columns(string $table): array { return DB::getSchemaBuilder()->getColumnListing($table); }
    private function rows(Request $request, $query): JsonResponse { $p=$query->paginate(min(max($request->integer('per_page',25),1),100)); return response()->json(['success'=>true,'data'=>$p->items(),'meta'=>['scope'=>'platform','request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$p->currentPage(),'per_page'=>$p->perPage(),'total'=>$p->total(),'last_page'=>$p->lastPage()]]]); }
    private function audit(Request $request,string $action,string $type,string $id): void { DB::table('audit_logs')->insert(['id'=>Str::uuid(),'actor_id'=>optional($request->user())->getAuthIdentifier(),'action'=>$action,'resource_type'=>$type,'resource_id'=>$id,'request_id'=>$request->header('X-Request-ID'),'metadata'=>json_encode(['scope'=>'platform']),'created_at'=>now()]); }
    private function forbidden(Request $request): JsonResponse { return $this->error('Platform administrator authorization is required.','PLATFORM_ACCESS_FORBIDDEN',403,$request); }
    private function error(string $message,string $code,int $status,Request $request): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
}
