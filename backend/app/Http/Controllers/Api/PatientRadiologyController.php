<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PatientRadiologyController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function overview(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        return $this->ok($request, [
            'availability' => 'available',
            'release_policy' => 'explicit_report_and_image_release_required',
            'counts' => [
                'released_orders' => (clone $this->releasedOrders($context))->count(),
                'appointments' => (clone $this->releasedAppointments($context))->count(),
                'released_studies' => (clone $this->releasedStudies($context))->count(),
                'released_reports' => (clone $this->releasedReports($context))->count(),
            ],
            'pacs' => $this->pacsAvailability(),
            'viewer' => ['available' => false, 'reason' => 'PACS_VIEWER_GATEWAY_NOT_CONFIGURED'],
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $query = $this->releasedOrders($context);
        $this->applyOrderFilters($query, $request);
        $rows = $query->orderByDesc('o.created_at')->orderByDesc('o.id')->paginate($this->perPage($request), ['o.id', 'o.order_number', 'o.priority', 'o.status', 'o.clinical_indication', 'o.signed_at', 'o.created_at', 'h.id as hospital_id', 'h.name as hospital_name', 'b.id as branch_id', 'b.name as branch_name', 'd.id as department_id', 'd.name as department_name', 'r.released_at']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => 'No released radiology examination orders are available.']);
    }

    public function orderDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $order = $this->releasedOrders($context)->where('o.id', $id)->first(['o.id', 'o.order_number', 'o.priority', 'o.status', 'o.clinical_indication', 'o.clinical_history', 'o.signed_at', 'o.created_at', 'h.id as hospital_id', 'h.name as hospital_name', 'b.id as branch_id', 'b.name as branch_name', 'd.id as department_id', 'd.name as department_name', 'r.released_at']);
        if (! $order) return $this->error($request, 'Released radiology order not found.', 'NOT_FOUND', 404);
        $items = DB::table('imaging_order_items as i')->join('imaging_procedures as p', 'p.id', '=', 'i.procedure_id')->leftJoin('imaging_modalities as m', 'm.id', '=', 'i.modality_id')->where('i.order_id', $id)->orderBy('i.id')->get(['i.id', 'i.status', 'i.anatomical_region', 'i.laterality', 'i.contrast_requested', 'p.id as procedure_id', 'p.code as procedure_code', 'p.name as examination_name', 'p.english_name', 'p.myanmar_name', 'm.id as modality_id', 'm.name as modality_name', 'm.dicom_modality_code']);
        return $this->ok($request, ['order' => $order, 'items' => $items, 'clinical_editing' => ['allowed' => false, 'reason' => 'PATIENT_PORTAL_READ_ONLY'], 'study_availability' => $this->studyAvailabilityForOrder($context, $id)]);
    }

    public function instructions(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $item = DB::table('imaging_order_items as i')->join('imaging_orders as o', 'o.id', '=', 'i.order_id')->join('imaging_procedures as p', 'p.id', '=', 'i.procedure_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'o.id')->whereIn('r.resource_type', ['imaging_order', 'radiology_order'])->where('r.release_status', 'released'); })->where('o.tenant_id', $context['tenant_id'])->whereIn('o.patient_id', $context['patient_ids'])->where('i.id', $id)->first(['i.id', 'p.id as procedure_id', 'p.name as examination_name']);
        if (! $item) return $this->error($request, 'Released radiology order item not found.', 'NOT_FOUND', 404);
        $reference = DB::table('imaging_procedure_versions')->where('procedure_id', $item->procedure_id)->whereIn('status', ['approved', 'active', 'published'])->orderByDesc('approved_at')->first(['preparation_reference', 'version']);
        return $this->ok($request, ['order_item_id' => (string) $item->id, 'examination_name' => $item->examination_name, 'available' => false, 'reason' => 'APPROVED_PREPARATION_CONTENT_NOT_PUBLISHED', 'source_reference' => $reference?->preparation_reference, 'procedure_version' => $reference?->version, 'message' => 'Preparation instructions are shown only after an approved radiology source publishes them.']);
    }

    public function tracking(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $order = $this->releasedOrders($context)->where('o.id', $id)->first(['o.id', 'o.order_number', 'o.status', 'o.created_at', 'o.signed_at']);
        if (! $order) return $this->error($request, 'Released radiology order not found.', 'NOT_FOUND', 404);
        $appointment = $this->releasedAppointments($context)->where('o.id', $id)->first(['a.id', 'a.starts_at', 'a.ends_at', 'a.status', 'room.name as room_name']);
        $performed = DB::table('imaging_performed_procedures as p')->join('imaging_order_items as i', 'i.id', '=', 'p.order_item_id')->where('p.tenant_id', $context['tenant_id'])->where('i.order_id', $id)->orderByDesc('p.created_at')->first(['p.id', 'p.status', 'p.started_at', 'p.completed_at']);
        $acquisition = $performed ? DB::table('imaging_acquisition_events')->where('performed_procedure_id', $performed->id ?? null)->orderByDesc('created_at')->first(['status', 'started_at', 'completed_at']) : null;
        $report = DB::table('radiology_reports as rr')->join('clinical_record_releases as cr', function ($join): void { $join->on('cr.resource_id', '=', 'rr.id')->whereIn('cr.resource_type', ['radiology_report', 'report'])->where('cr.release_status', 'released'); })->where('rr.tenant_id', $context['tenant_id'])->whereIn('rr.patient_id', $context['patient_ids'])->where('rr.order_id', $id)->whereNotNull('rr.released_at')->first(['rr.status', 'rr.version', 'rr.released_at']);
        return $this->ok($request, ['order' => $order, 'appointment' => $appointment, 'actual_workflow' => ['performed_status' => $performed?->status, 'started_at' => $performed?->started_at, 'completed_at' => $performed?->completed_at, 'acquisition_status' => $acquisition?->status, 'acquisition_started_at' => $acquisition?->started_at, 'acquisition_completed_at' => $acquisition?->completed_at], 'report' => $report, 'estimate' => ['available' => false, 'reason' => 'TURNAROUND_ESTIMATE_NOT_PUBLISHED']]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->releasedAppointments($context)->orderBy('a.starts_at')->paginate($this->perPage($request), ['a.id', 'a.order_item_id', 'a.starts_at', 'a.ends_at', 'a.status', 'room.name as room_name', 'm.name as modality_name', 'o.order_number']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => 'No released radiology appointments are available.']);
    }

    public function studies(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $query = $this->releasedStudies($context);
        if ($request->filled('modality')) $query->where('m.id', $request->string('modality')->toString());
        if ($request->filled('hospital_id')) $query->where('h.id', $request->string('hospital_id')->toString());
        if ($request->filled('from')) $query->where('s.study_date', '>=', $request->date('from'));
        if ($request->filled('to')) $query->where('s.study_date', '<=', $request->date('to'));
        if ($request->boolean('reports_only')) $query->whereNotNull('rr.id');
        $rows = $query->orderByDesc('s.study_date')->orderByDesc('s.id')->paginate($this->perPage($request), ['s.id', 's.study_date', 's.study_description', 's.status', 'p.name as examination_name', 'm.id as modality_id', 'm.name as modality_name', 'h.id as hospital_id', 'h.name as hospital_name', 'd.name as department_name', 'rr.id as report_id', 'rr.version as report_version', 'r.released_at']);
        $data = collect($rows->items())->map(fn ($row) => $this->studyResource($context, $row))->values();
        return $this->paginated($request, $data, $rows, ['empty_message' => 'No released imaging studies are available.']);
    }

    public function studyDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedStudies($context)->where('s.id', $id)->first(['s.id', 's.study_date', 's.study_description', 's.status', 'p.name as examination_name', 'p.anatomical_region', 'm.id as modality_id', 'm.name as modality_name', 'h.id as hospital_id', 'h.name as hospital_name', 'd.name as department_name', 'rr.id as report_id', 'rr.version as report_version', 'r.released_at']);
        if (! $row) return $this->error($request, 'Released imaging study not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['study' => $this->studyResource($context, $row), 'viewer' => ['available' => $this->imageGrant($context, $id) !== null && $this->pacsAvailable(), 'reason' => $this->imageGrant($context, $id) ? ($this->pacsAvailable() ? null : 'PACS_VIEWER_GATEWAY_NOT_CONFIGURED') : 'IMAGE_ACCESS_NOT_RELEASED']]);
    }

    public function series(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->releasedStudies($context)->where('s.id', $id)->exists()) return $this->error($request, 'Released imaging study not found.', 'NOT_FOUND', 404);
        $rows = DB::table('dicom_series')->where('study_id', $id)->whereNotIn('status', ['quarantined', 'entered_in_error'])->orderBy('series_number')->orderBy('id')->get(['id', 'series_instance_uid', 'series_number', 'series_description', 'modality', 'instance_count', 'status']);
        return $this->ok($request, ['data' => $rows, 'image_access' => $this->imageGrant($context, $id) ? 'granted' : 'not_released']);
    }

    public function viewerSession(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->releasedStudies($context)->where('s.id', $id)->exists()) return $this->error($request, 'Released imaging study not found.', 'NOT_FOUND', 404);
        $grant = $this->imageGrant($context, $id);
        if (! $grant || ! $grant->allow_images) return $this->error($request, 'Image access has not been released for this study.', 'IMAGE_ACCESS_NOT_RELEASED', 403);
        if (! $this->pacsAvailable()) return $this->error($request, 'The private PACS/DICOMweb viewer gateway is not configured in this environment.', 'PACS_VIEWER_GATEWAY_NOT_CONFIGURED', 503);
        $raw = Str::random(64);
        $sessionId = (string) Str::uuid(); $expires = now()->addMinutes(10);
        DB::table('patient_imaging_viewer_sessions')->insert(['id' => $sessionId, 'grant_id' => $grant->id, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $grant->patient_id, 'study_id' => $id, 'session_digest' => hash('sha256', $raw), 'status' => 'active', 'issued_at' => now(), 'expires_at' => $expires]);
        $this->audit($request, $context, 'radiology.viewer_session.created', 'dicom_study', $id);
        return $this->ok($request, ['session_id' => $sessionId, 'session_token' => $raw, 'expires_at' => $expires->toISOString(), 'operations' => ['metadata' => true, 'rendered_images' => true, 'dicom_export' => (bool) $grant->allow_dicom_export]]);
    }

    public function studyMetadata(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedStudies($context)->where('s.id', $id)->first(['s.id', 's.study_date', 's.study_description', 's.status', 'p.name as examination_name', 'm.name as modality_name']);
        if (! $row) return $this->error($request, 'Released imaging study not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['study' => $this->studyResource($context, $row), 'metadata_source' => 'canonical_dicom_studies', 'private_pacs_fields' => false]);
    }

    public function instances(Request $request, string $id, string $seriesId): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->validViewerSession($request, $context, $id)) return $this->error($request, 'A current study-scoped viewer session is required.', 'VIEWER_SESSION_REQUIRED', 403);
        $series = DB::table('dicom_series')->where('id', $seriesId)->where('study_id', $id)->first(['id']);
        if (! $series || ! $this->releasedStudies($context)->where('s.id', $id)->exists()) return $this->error($request, 'Authorized imaging series not found.', 'NOT_FOUND', 404);
        $rows = DB::table('dicom_instances')->where('series_id', $seriesId)->whereNotIn('status', ['quarantined', 'entered_in_error'])->orderBy('instance_number')->orderBy('id')->paginate($this->perPage($request), ['id', 'sop_instance_uid', 'sop_class_uid', 'instance_number', 'frame_count', 'status']);
        return $this->paginated($request, $rows->items(), $rows, ['image_gateway' => ['available' => false, 'reason' => 'PACS_IMAGE_GATEWAY_NOT_CONFIGURED']]);
    }

    public function frame(Request $request, string $id, string $seriesId, string $instanceId, string $frame): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->validViewerSession($request, $context, $id)) return $this->error($request, 'A current study-scoped viewer session is required.', 'VIEWER_SESSION_REQUIRED', 403);
        $valid = DB::table('dicom_instances as i')->join('dicom_series as s', 's.id', '=', 'i.series_id')->where('i.id', $instanceId)->where('s.id', $seriesId)->where('s.study_id', $id)->whereNotIn('i.status', ['quarantined', 'entered_in_error'])->exists();
        if (! $valid || ! ctype_digit($frame) || (int) $frame < 0) return $this->error($request, 'Authorized image frame not found.', 'NOT_FOUND', 404);
        return $this->error($request, 'Private PACS rendered-frame retrieval is not configured for this environment.', 'PACS_IMAGE_GATEWAY_NOT_CONFIGURED', 503);
    }

    public function reports(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->releasedReports($context)->orderByDesc('rr.released_at')->paginate($this->perPage($request), ['rr.id', 'rr.report_number', 'rr.status', 'rr.version', 'rr.signed_at', 'rr.released_at', 'p.name as examination_name', 'm.name as modality_name', 'h.name as hospital_name']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => 'No released radiology reports are available.']);
    }

    public function reportDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedReports($context)->where('rr.id', $id)->first(['rr.id', 'rr.report_number', 'rr.status', 'rr.version', 'rr.signed_at', 'rr.released_at', 'p.name as examination_name', 'm.name as modality_name', 'h.name as hospital_name', 's.id as study_id']);
        if (! $row) return $this->error($request, 'Released radiology report not found.', 'NOT_FOUND', 404);
        $version = DB::table('radiology_report_versions')->where('report_id', $id)->where('version', $row->version)->first(['version', 'status', 'snapshot', 'created_at']);
        return $this->ok($request, ['report' => $row, 'current_version' => $version ? ['version' => $version->version, 'status' => $version->status, 'released_content' => $this->releasedReportContent($version->snapshot), 'created_at' => $version->created_at] : null, 'image_link' => $row->study_id ? ['study_id' => (string) $row->study_id, 'available' => $this->imageGrant($context, $row->study_id) !== null] : ['available' => false, 'reason' => 'NO_LINKED_RELEASED_STUDY']]);
    }

    public function reportBinary(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedReports($context)->where('rr.id', $id)->first(['rr.id']);
        if (! $row) return $this->error($request, 'Released radiology report not found.', 'NOT_FOUND', 404);
        return $this->error($request, 'Private radiology report PDF streaming is not configured for this environment.', 'RADIOLOGY_REPORT_STREAM_NOT_CONFIGURED', 503);
    }

    public function reportQr(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $report = $this->releasedReports($context)->where('rr.id', $id)->first(['rr.id', 'rr.patient_id', 'rr.version']);
        if (! $report) return $this->error($request, 'Released radiology report not found.', 'NOT_FOUND', 404);
        $raw = Str::random(48); $tokenId = (string) Str::uuid(); $expires = now()->addMinutes(10);
        DB::table('patient_radiology_qr_tokens')->insert(['id' => $tokenId, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $report->patient_id, 'report_id' => $id, 'report_version' => $report->version, 'token_digest' => hash('sha256', $raw), 'issued_at' => now(), 'expires_at' => $expires]);
        return $this->ok($request, ['token' => $raw, 'token_id' => $tokenId, 'purpose' => 'radiology_report_authenticity', 'report_version' => $report->version, 'expires_at' => $expires->toISOString(), 'contains_phi' => false, 'full_access_granted' => false]);
    }

    private function releasedOrders(array $context)
    {
        return DB::table('imaging_orders as o')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'o.id')->whereIn('r.resource_type', ['imaging_order', 'radiology_order'])->where('r.release_status', 'released'); })->leftJoin('hospitals as h', 'h.id', '=', 'o.hospital_id')->leftJoin('branches as b', 'b.id', '=', 'o.branch_id')->leftJoin('radiology_departments as d', 'd.id', '=', 'o.department_id')->where('o.tenant_id', $context['tenant_id'])->whereIn('o.patient_id', $context['patient_ids'])->whereNotNull('o.signed_at')->whereNotIn('o.status', ['draft', 'cancelled', 'entered_in_error'])->select(['o.id', 'o.patient_id', 'o.order_number', 'o.priority', 'o.status', 'o.clinical_indication', 'o.clinical_history', 'o.signed_at', 'o.created_at', 'h.id as hospital_id', 'h.name as hospital_name', 'b.id as branch_id', 'b.name as branch_name', 'd.id as department_id', 'd.name as department_name', 'r.released_at'])->distinct();
    }

    private function releasedAppointments(array $context)
    {
        return DB::table('imaging_appointments as a')->join('imaging_order_items as i', 'i.id', '=', 'a.order_item_id')->join('imaging_orders as o', 'o.id', '=', 'i.order_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'o.id')->whereIn('r.resource_type', ['imaging_order', 'radiology_order'])->where('r.release_status', 'released'); })->leftJoin('imaging_rooms as room', 'room.id', '=', 'a.room_id')->leftJoin('imaging_modalities as m', 'm.id', '=', 'a.modality_id')->where('a.tenant_id', $context['tenant_id'])->whereIn('a.patient_id', $context['patient_ids'])->whereNotIn('a.status', ['cancelled', 'entered_in_error'])->select(['a.id', 'a.order_item_id', 'a.starts_at', 'a.ends_at', 'a.status', 'room.name as room_name', 'm.name as modality_name', 'o.id as order_id', 'o.order_number'])->distinct();
    }

    private function releasedStudies(array $context)
    {
        return DB::table('dicom_studies as s')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 's.id')->whereIn('r.resource_type', ['imaging_study', 'dicom_study', 'study'])->where('r.release_status', 'released'); })->leftJoin('imaging_orders as o', 'o.id', '=', 's.order_id')->leftJoin('imaging_order_items as oi', 'oi.order_id', '=', 'o.id')->leftJoin('imaging_procedures as p', 'p.id', '=', 'oi.procedure_id')->leftJoin('imaging_modalities as m', 'm.id', '=', 's.modality_id')->leftJoin('radiology_departments as d', 'd.id', '=', 'o.department_id')->leftJoin('hospitals as h', 'h.id', '=', 'o.hospital_id')->leftJoin('radiology_reports as rr', function ($join): void { $join->on('rr.study_id', '=', 's.id')->whereNotNull('rr.released_at')->whereIn('rr.status', ['final', 'amended', 'corrected', 'released']); })->where('s.tenant_id', $context['tenant_id'])->whereIn('s.patient_id', $context['patient_ids'])->whereNotIn('s.status', ['quarantined', 'entered_in_error'])->select(['s.id', 's.patient_id', 's.study_date', 's.study_description', 's.status', 'p.name as examination_name', 'p.anatomical_region', 'm.id as modality_id', 'm.name as modality_name', 'h.id as hospital_id', 'h.name as hospital_name', 'd.name as department_name', 'rr.id as report_id', 'rr.version as report_version', 'r.released_at'])->distinct();
    }

    private function releasedReports(array $context)
    {
        return DB::table('radiology_reports as rr')->join('clinical_record_releases as cr', function ($join): void { $join->on('cr.resource_id', '=', 'rr.id')->whereIn('cr.resource_type', ['radiology_report', 'report'])->where('cr.release_status', 'released'); })->leftJoin('imaging_procedures as p', 'p.id', '=', 'rr.procedure_id')->leftJoin('imaging_modalities as m', 'm.id', '=', 'p.modality_id')->leftJoin('imaging_orders as ro', 'ro.id', '=', 'rr.order_id')->leftJoin('hospitals as h', 'h.id', '=', 'ro.hospital_id')->leftJoin('dicom_studies as s', 's.id', '=', 'rr.study_id')->where('rr.tenant_id', $context['tenant_id'])->whereIn('rr.patient_id', $context['patient_ids'])->whereNotNull('rr.signed_at')->whereNotNull('rr.released_at')->whereIn('rr.status', ['final', 'amended', 'corrected', 'released'])->select(['rr.id', 'rr.patient_id', 'rr.report_number', 'rr.status', 'rr.version', 'rr.signed_at', 'rr.released_at', 'p.name as examination_name', 'm.name as modality_name', 'h.name as hospital_name', 's.id as study_id'])->distinct();
    }

    private function applyOrderFilters($query, Request $request): void
    {
        if ($request->filled('status')) $query->where('o.status', $request->string('status')->toString());
        if ($request->filled('hospital_id')) $query->where('o.hospital_id', $request->string('hospital_id')->toString());
        if ($request->filled('modality')) $query->whereExists(function ($sub) use ($request): void { $sub->select(DB::raw('1'))->from('imaging_order_items as fi')->join('imaging_modalities as fm', 'fm.id', '=', 'fi.modality_id')->whereColumn('fi.order_id', 'o.id')->where('fm.id', $request->string('modality')->toString()); });
        if ($request->filled('q')) { $term = '%'.$request->string('q')->toString().'%'; $query->where(function ($nested) use ($term): void { $nested->where('o.order_number', 'ilike', $term)->orWhere('o.clinical_indication', 'ilike', $term); }); }
        if ($request->filled('from')) $query->where('o.created_at', '>=', $request->date('from'));
        if ($request->filled('to')) $query->where('o.created_at', '<=', $request->date('to'));
    }

    private function studyAvailabilityForOrder(array $context, string $orderId): array
    {
        $study = $this->releasedStudies($context)->where('s.order_id', $orderId)->first(['s.id']);
        return ['available' => (bool) $study, 'study_id' => $study?->id, 'images' => $study ? ($this->imageGrant($context, $study->id) ? 'released' : 'not_released') : 'not_available', 'report' => $study && $this->releasedReports($context)->where('rr.study_id', $study->id)->exists() ? 'released' : 'not_available'];
    }

    private function imageGrant(array $context, string $studyId): ?object
    {
        return DB::table('patient_imaging_access_grants')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->whereIn('patient_id', $context['patient_ids'])->where('study_id', $studyId)->where('allow_metadata', true)->whereNull('revoked_at')->where(function ($query): void { $query->whereNull('expires_at')->orWhere('expires_at', '>', now()); })->orderByDesc('issued_at')->first();
    }

    private function validViewerSession(Request $request, array $context, string $studyId): bool
    {
        $token = $request->header('X-Viewer-Session');
        if (! $token) return false;
        return DB::table('patient_imaging_viewer_sessions')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->whereIn('patient_id', $context['patient_ids'])->where('study_id', $studyId)->where('session_digest', hash('sha256', $token))->where('status', 'active')->whereNull('revoked_at')->where('expires_at', '>', now())->exists();
    }

    private function studyResource(array $context, object $row): array
    {
        $grant = $this->imageGrant($context, (string) $row->id);
        return ['id' => (string) $row->id, 'modality' => $row->modality_name, 'examination_name' => $row->examination_name, 'study_date' => $row->study_date, 'hospital' => $row->hospital_id ? ['id' => (string) $row->hospital_id, 'name' => $row->hospital_name] : null, 'department' => $row->department_name, 'imaging_availability' => $grant?->allow_images ? 'available' : 'not_released', 'report_availability' => $row->report_id ? 'available' : 'not_available', 'report_id' => $row->report_id ? (string) $row->report_id : null, 'anatomical_region' => $row->anatomical_region ?? null, 'actions' => ['view_images' => (bool) ($grant?->allow_images), 'view_report' => (bool) $row->report_id, 'download_report' => $row->report_id ? (bool) ($this->releasedReports($context)->where('rr.id', $row->report_id)->value('id')) : false, 'export_dicom' => (bool) ($grant?->allow_dicom_export)]];
    }

    private function releasedReportContent(?string $snapshot): array
    {
        $data = json_decode($snapshot ?: '{}', true);
        if (! is_array($data)) return [];
        $allowed = ['clinical_indication', 'technique', 'comparison', 'findings', 'impression', 'recommendations', 'author_name', 'reporting_practitioner', 'source_hospital'];
        return collect($allowed)->filter(fn ($key) => array_key_exists($key, $data))->mapWithKeys(fn ($key) => [$key => $data[$key]])->all();
    }

    private function pacsAvailability(): array { return ['available' => $this->pacsAvailable(), 'reason' => $this->pacsAvailable() ? null : 'NO_VERIFIED_ACTIVE_PACS_DICOMWEB_CONNECTION']; }
    private function pacsAvailable(): bool { return DB::table('pacs_connections')->where('status', 'active')->where(function ($query): void { $query->whereNotNull('base_url')->orWhereNotNull('dicomweb_reference'); })->exists(); }
    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
    private function paginated(Request $request, mixed $data, mixed $rows, array $extra = []): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => array_merge(['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]], $extra)]); }
    private function ok(Request $request, mixed $data, int $status = 200): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function error(Request $request, string $message, string $code, int $status): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function forbidden(Request $request): JsonResponse { return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403); }
    private function audit(Request $request, array $context, string $action, string $type, string $id): void { DB::table('patient_portal_access_events')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'action' => $action, 'resource_type' => $type, 'resource_reference' => $id, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['outcome' => 'success']), 'created_at' => now()]); }
}
