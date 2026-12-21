<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PatientLaboratoryController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function overview(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        return $this->ok($request, [
            'availability' => 'available',
            'release_policy' => 'explicit_release_required',
            'counts' => [
                'released_orders' => (clone $this->releasedOrders($context))->count(),
                'released_results' => (clone $this->releasedResults($context))->count(),
                'released_reports' => (clone $this->releasedReports($context))->count(),
            ],
            'clinical_interpretation' => 'The portal displays the laboratory source values and published interpretation only. It does not diagnose or provide emergency alerting.',
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->releasedOrders($context)->orderByDesc('o.ordered_at')->paginate($this->perPage($request), ['o.id', 'o.order_number', 'o.priority', 'o.status', 'o.ordered_at', 'o.signed_at', 'r.released_at']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => 'No released laboratory orders are available.']);
    }

    public function orderDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $order = $this->releasedOrders($context)->where('o.id', $id)->first(['o.id', 'o.order_number', 'o.priority', 'o.status', 'o.clinical_indication', 'o.ordered_at', 'o.signed_at', 'r.released_at']);
        if (! $order) return $this->error($request, 'Released laboratory order not found.', 'NOT_FOUND', 404);
        $items = DB::table('laboratory_order_items as i')->leftJoin('laboratory_tests as t', 't.id', '=', 'i.test_id')->where('i.order_id', $id)->orderBy('i.created_at')->get(['i.id', 'i.test_id', 'i.panel_id', 'i.status', 't.internal_code', 't.name', 't.localized_name', 't.result_type', 't.reporting_unit']);
        return $this->ok($request, ['order' => $order, 'items' => $items]);
    }

    public function tracking(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $order = $this->releasedOrders($context)->where('o.id', $id)->first(['o.id', 'o.order_number', 'o.status', 'o.ordered_at']);
        if (! $order) return $this->error($request, 'Released laboratory order not found.', 'NOT_FOUND', 404);
        $items = DB::table('laboratory_order_items as i')->leftJoin('laboratory_test_executions as e', 'e.order_item_id', '=', 'i.id')->leftJoin('laboratory_accessions as a', 'a.order_id', '=', 'i.order_id')->where('i.order_id', $id)->select(['i.id', 'i.status as order_item_status', 'a.status as accession_status', 'e.status as execution_status', 'e.started_at', 'e.completed_at'])->orderBy('i.created_at')->get();
        return $this->ok($request, ['order' => $order, 'tracking' => $items, 'timers' => ['available' => false, 'reason' => 'TURNAROUND_ESTIMATE_NOT_PUBLISHED']]);
    }

    public function results(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->releasedResults($context)->orderByDesc('o.observed_at')->paginate($this->perPage($request), ['o.id', 'o.original_value', 'o.value_numeric', 'o.value_text', 'o.unit', 'o.method', 'o.observed_at', 'o.status', 'o.interpretation_flag', 'o.reference_interval_snapshot', 't.id as test_id', 't.name as test_name', 'c.id as component_id', 'c.name as component_name', 'ord.id as order_id', 'ord.order_number']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => 'No released laboratory results are available.']);
    }

    public function resultDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedResults($context)->where('o.id', $id)->first(['o.id', 'o.original_value', 'o.value_numeric', 'o.value_text', 'o.unit', 'o.method', 'o.observed_at', 'o.status', 'o.interpretation_flag', 'o.reference_interval_snapshot', 'o.provenance', 't.id as test_id', 't.name as test_name', 'c.id as component_id', 'c.name as component_name', 'ord.id as order_id', 'ord.order_number']);
        if (! $row) return $this->error($request, 'Released laboratory result not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['result' => $row, 'semantics' => ['value' => 'typed source value', 'original_value' => 'source comparator/value text', 'reference_interval' => 'snapshot only; no interval is invented', 'interpretation' => 'published laboratory interpretation only']]);
    }

    public function history(Request $request): JsonResponse
    {
        return $this->results($request);
    }

    public function trends(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $testId = $request->query('test_id');
        if (! $testId) return $this->ok($request, ['available' => false, 'points' => [], 'reason' => 'TEST_ID_REQUIRED']);
        $query = $this->releasedResults($context)->where('t.id', $testId);
        $unit = $request->query('unit');
        if ($unit) $query->where('o.unit', $unit);
        $rows = $query->whereNotNull('o.value_numeric')->orderBy('o.observed_at')->get(['o.id', 'o.value_numeric', 'o.unit', 'o.method', 'o.observed_at', 'c.id as component_id', 'c.name as component_name']);
        $methods = $rows->pluck('method')->filter()->unique()->values();
        $units = $rows->pluck('unit')->filter()->unique()->values();
        $compatible = $rows->count() >= 2 && $units->count() <= 1 && $methods->count() <= 1;
        return $this->ok($request, ['available' => $compatible, 'points' => $compatible ? $rows : [], 'reason' => $compatible ? null : 'COMPATIBLE_RELEASED_NUMERIC_RESULTS_NOT_AVAILABLE', 'compatibility' => ['same_test' => true, 'same_unit' => $units->count() <= 1, 'same_method' => $methods->count() <= 1]]);
    }

    public function trendDetails(Request $request, string $testId): JsonResponse
    {
        $request->query->set('test_id', $testId);
        return $this->trends($request);
    }

    public function reports(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->releasedReports($context)->orderByDesc('r.released_at')->paginate($this->perPage($request), ['r.id', 'r.report_number', 'r.status', 'r.version', 'r.signed_at', 'r.released_at', 'a.accession_number']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => 'No released laboratory reports are available.']);
    }

    public function reportDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedReports($context)->where('r.id', $id)->first(['r.id', 'r.report_number', 'r.status', 'r.version', 'r.signed_at', 'r.released_at', 'a.accession_number']);
        if (! $row) return $this->error($request, 'Released laboratory report not found.', 'NOT_FOUND', 404);
        $version = DB::table('laboratory_report_versions')->where('report_id', $id)->where('version', $row->version)->first(['version', 'snapshot', 'status', 'created_at']);
        return $this->ok($request, ['report' => $row, 'current_version' => $version, 'preview_available' => false, 'download_available' => false]);
    }

    public function reportBinary(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->releasedReports($context)->where('r.id', $id)->exists()) return $this->error($request, 'Released laboratory report not found.', 'NOT_FOUND', 404);
        return $this->error($request, 'Private laboratory report streaming is not configured for this environment.', 'LABORATORY_REPORT_STREAM_NOT_CONFIGURED', 503);
    }

    public function reportQr(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $report = $this->releasedReports($context)->where('r.id', $id)->first(['r.id', 'r.patient_id', 'r.version']);
        if (! $report) return $this->error($request, 'Released laboratory report not found.', 'NOT_FOUND', 404);
        $raw = Str::random(48); $tokenId = (string) Str::uuid();
        DB::table('patient_secure_qr_tokens')->insert(['id' => $tokenId, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $report->patient_id, 'purpose' => 'laboratory_report', 'resource_id' => $id, 'resource_version' => (string) $report->version, 'token_digest' => hash('sha256', $raw), 'issued_at' => now(), 'expires_at' => now()->addMinutes(10)]);
        return $this->ok($request, ['token' => $raw, 'token_id' => $tokenId, 'purpose' => 'laboratory_report', 'expires_at' => now()->addMinutes(10)->toISOString(), 'contains_phi' => false]);
    }

    private function releasedOrders(array $context)
    {
        return DB::table('laboratory_orders as o')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'o.id')->where('r.resource_type', 'laboratory_order')->where('r.release_status', 'released'); })->where('o.tenant_id', $context['tenant_id'])->whereIn('o.patient_id', $context['patient_ids'])->select(['o.id', 'o.patient_id', 'o.order_number', 'o.priority', 'o.status', 'o.clinical_indication', 'o.ordered_at', 'o.signed_at', 'r.released_at'])->distinct();
    }

    private function releasedResults(array $context)
    {
        return DB::table('laboratory_observations as o')->join('laboratory_test_executions as e', 'e.id', '=', 'o.execution_id')->join('laboratory_order_items as oi', 'oi.id', '=', 'e.order_item_id')->join('laboratory_orders as ord', 'ord.id', '=', 'oi.order_id')->leftJoin('laboratory_tests as t', 't.id', '=', 'oi.test_id')->leftJoin('laboratory_test_components as c', 'c.id', '=', 'o.component_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'o.id')->where('r.resource_type', 'laboratory_observation')->where('r.release_status', 'released'); })->where('o.tenant_id', $context['tenant_id'])->whereIn('ord.patient_id', $context['patient_ids'])->whereIn('o.status', ['final', 'verified'])->select(['o.id', 'o.original_value', 'o.value_numeric', 'o.value_text', 'o.unit', 'o.method', 'o.observed_at', 'o.status', 'o.interpretation_flag', 'o.reference_interval_snapshot', 'o.provenance', 't.id as test_id', 't.name as test_name', 'c.id as component_id', 'c.name as component_name', 'ord.id as order_id', 'ord.order_number'])->distinct();
    }

    private function releasedReports(array $context)
    {
        return DB::table('laboratory_diagnostic_reports as r')->join('laboratory_accessions as a', 'a.id', '=', 'r.accession_id')->join('clinical_record_releases as cr', function ($join): void { $join->on('cr.resource_id', '=', 'r.id')->where('cr.resource_type', 'laboratory_report')->where('cr.release_status', 'released'); })->where('r.tenant_id', $context['tenant_id'])->whereIn('r.patient_id', $context['patient_ids'])->whereNotNull('r.released_at')->whereIn('r.status', ['final', 'signed', 'released', 'amended'])->select(['r.id', 'r.patient_id', 'r.report_number', 'r.status', 'r.version', 'r.signed_at', 'r.released_at', 'a.accession_number'])->distinct();
    }

    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
    private function paginated(Request $request, mixed $data, mixed $rows, array $extra = []): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => array_merge(['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]], $extra)]); }
    private function ok(Request $request, mixed $data, int $status = 200): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function error(Request $request, string $message, string $code, int $status): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function forbidden(Request $request): JsonResponse { return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403); }
}
