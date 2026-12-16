<?php
namespace App\Http\Controllers\Api;

use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Phase 26 boundary. Analytics is derived-only and AI never writes clinical/financial records. */
class AnalyticsController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return response()->json(['success'=>false,'message'=>'Authorized tenant context is required','code'=>'TENANT_CONTEXT_REQUIRED','meta'=>['request_id'=>$request->header('X-Request-ID')]],403);
        $data = match (true) {
            str_ends_with($resource, 'patients') => ['registered_patients' => DB::table('patients')->where('tenant_id', $tenantId)->count()],
            str_ends_with($resource, 'appointments') => ['appointments' => DB::table('appointments')->where('tenant_id', $tenantId)->count(), 'today' => DB::table('appointments')->where('tenant_id', $tenantId)->whereDate('starts_at', today())->count()],
            str_ends_with($resource, 'opd') => ['active_encounters' => DB::table('encounters')->where('tenant_id', $tenantId)->whereNotIn('status', ['completed', 'cancelled', 'entered_in_error'])->count()],
            str_ends_with($resource, 'queues') => ['waiting' => DB::table('queue_entries')->whereIn('status', ['waiting', 'called'])->whereExists(fn ($q) => $q->from('queue_definitions')->whereColumn('queue_definitions.id', 'queue_entries.queue_id')->where('queue_definitions.tenant_id', $tenantId))->count()],
            str_ends_with($resource, 'overview') || str_ends_with($resource, 'executive') => $this->overview($tenantId),
            default => ['status' => 'no_metric_definition', 'records' => 0],
        };
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID'),'scope'=>'authorized tenant scope','source'=>'postgresql']]);
    }

    private function overview(string $tenantId): array
    {
        return ['registered_patients' => DB::table('patients')->where('tenant_id', $tenantId)->count(), 'appointments_today' => DB::table('appointments')->where('tenant_id', $tenantId)->whereDate('starts_at', today())->count(), 'active_encounters' => DB::table('encounters')->where('tenant_id', $tenantId)->whereNotIn('status', ['completed', 'cancelled', 'entered_in_error'])->count()];
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires validated data lineage, authorized scope, metric/report policy and configured analytics service. No dashboard, report, pipeline, forecast or AI request was created.",'code'=>'ANALYTICS_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} is not available in the authorized analytics scope.",'code'=>'ANALYTICS_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $ai = preg_match('/ai|draft|model|prompt|capabilit|knowledge/i',$resource) === 1;
        $clinical = preg_match('/patient|clinical|medical|quality|safety/i',$resource) === 1;
        $message = $ai ? 'AI capability approval, tenant scope, purpose, model/prompt governance and human review are required; no AI output was accepted or clinical/financial record changed.' : ($clinical ? 'Clinical analytics requires minimum-necessary scope, approved metric definition, source lineage and privacy controls; no patient-level clinical fact was produced.' : "{$resource} {$action} requires the configured analytics workflow and authorization.");
        return response()->json(['success'=>false,'message'=>$message,'code'=>$ai?'AI_GOVERNANCE_REQUIRED':($clinical?'CLINICAL_ANALYTICS_AUTHORIZATION_REQUIRED':'ANALYTICS_WORKFLOW_NOT_CONFIGURED'),'request_id'=>$request->header('X-Request-ID')],503);
    }
}
