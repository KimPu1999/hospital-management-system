<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PatientHealthRecordController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function overview(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $release = DB::table('clinical_record_releases')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->where('release_status', 'released');
        $counts = [
            'opd_visits' => (clone $release)->whereIn('resource_type', ['encounter', 'opd_encounter'])->count(),
            'ipd_admissions' => (clone $release)->whereIn('resource_type', ['inpatient_encounter', 'ipd_admission'])->count(),
            'medical_documents' => (clone $release)->where('resource_type', 'clinical_document_version')->count(),
            'diagnoses' => (clone $release)->whereIn('resource_type', ['encounter_diagnosis', 'diagnosis'])->count(),
        ];
        return response()->json(['success' => true, 'data' => ['availability' => 'available', 'counts' => $counts, 'release_policy' => 'explicit_release_required'], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function timeline(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $events = collect();
        $encounters = DB::table('encounters as e')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'e.id')->whereIn('r.resource_type', ['encounter', 'opd_encounter'])->where('r.release_status', 'released'); })->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->where('e.tenant_id', $context['tenant_id'])->whereIn('e.patient_id', $context['patient_ids'])->whereNotIn('e.status', ['entered_in_error', 'cancelled'])->orderByDesc(DB::raw('COALESCE(e.starts_at, e.created_at)'))->limit(250)->get(['e.id', 'e.encounter_type', 'e.encounter_reference', 'e.status', 'e.starts_at', 'e.created_at', 'h.id as hospital_id', 'h.name as hospital_name', 'd.name as department_name']);
        foreach ($encounters as $row) $events->push(['id' => (string) $row->id, 'type' => $row->encounter_type === 'ipd' ? 'ipd_encounter' : 'opd_encounter', 'title' => $row->encounter_type === 'ipd' ? 'Released inpatient episode' : 'Released OPD consultation', 'occurred_at' => $row->starts_at ?: $row->created_at, 'hospital' => $row->hospital_id ? ['id' => (string) $row->hospital_id, 'name' => $row->hospital_name] : null, 'department' => $row->department_name ? ['name' => $row->department_name] : null, 'record_reference' => $row->encounter_reference, 'availability' => 'available']);
        $documents = DB::table('clinical_document_versions as v')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'v.id')->where('r.resource_type', 'clinical_document_version')->where('r.release_status', 'released'); })->where('v.tenant_id', $context['tenant_id'])->whereIn('v.patient_id', $context['patient_ids'])->orderByDesc(DB::raw('COALESCE(v.effective_at, v.created_at)'))->limit(250)->get(['v.id', 'v.category', 'v.effective_at', 'v.created_at', 'v.version', 'v.source_institution']);
        foreach ($documents as $row) $events->push(['id' => (string) $row->id, 'type' => 'medical_document', 'title' => 'Released medical document', 'category' => $row->category, 'occurred_at' => $row->effective_at ?: $row->created_at, 'source' => $row->source_institution, 'record_version' => (string) $row->version, 'availability' => 'available']);
        $events = $events->sortByDesc('occurred_at')->values();
        $page = max($request->integer('page', 1), 1); $perPage = min(max($request->integer('per_page', 25), 1), 100); $slice = $events->slice(($page - 1) * $perPage, $perPage)->values();
        return response()->json(['success' => true, 'data' => $slice, 'meta' => ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $events->count(), 'last_page' => (int) ceil($events->count() / $perPage)]]]);
    }

    public function opd(Request $request): JsonResponse { return $this->encounterList($request, 'opd'); }
    public function ipd(Request $request): JsonResponse { return $this->encounterList($request, 'ipd'); }

    public function opdDetails(Request $request, string $id): JsonResponse { return $this->encounterDetails($request, $id, 'opd'); }
    public function ipdDetails(Request $request, string $id): JsonResponse { return $this->encounterDetails($request, $id, 'ipd'); }

    public function discharge(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = DB::table('inpatient_discharge_summaries as s')->join('inpatient_discharges as d', 'd.id', '=', 's.discharge_id')->join('inpatient_encounters as e', 'e.id', '=', 'd.inpatient_encounter_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 's.id')->where('r.resource_type', 'discharge_summary')->where('r.release_status', 'released'); })->where('e.tenant_id', $context['tenant_id'])->whereIn('e.patient_id', $context['patient_ids'])->where('s.id', $id)->whereNotNull('s.released_at')->first(['s.id', 's.version', 's.content', 's.status', 's.signed_at', 's.released_at', 'd.discharge_number']);
        if (! $row) return $this->error('Released discharge summary not found.', 'NOT_FOUND', 404, $request);
        $this->audit($request, $context, 'medical_record.discharge.viewed', 'discharge_summary', $id);
        return response()->json(['success' => true, 'data' => ['id' => (string) $row->id, 'reference' => $row->discharge_number, 'version' => (int) $row->version, 'status' => $row->status, 'content' => $row->content, 'signed_at' => $row->signed_at, 'released_at' => $row->released_at], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function consultations(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = DB::table('clinical_notes as n')->join('encounters as e', 'e.id', '=', 'n.encounter_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'e.id')->whereIn('r.resource_type', ['encounter', 'opd_encounter'])->where('r.release_status', 'released'); })->leftJoin('clinical_note_versions as v', function ($join): void { $join->on('v.note_id', '=', 'n.id')->on('v.version', '=', 'n.current_version'); })->where('e.tenant_id', $context['tenant_id'])->whereIn('e.patient_id', $context['patient_ids'])->where('e.id', $id)->whereIn('n.status', ['signed', 'amended'])->first(['e.id as encounter_id', 'e.encounter_reference', 'e.starts_at', 'n.note_type', 'n.status', 'n.current_version', 'v.subjective', 'v.objective', 'v.assessment', 'v.plan']);
        if (! $row) return $this->error('Released consultation summary not found.', 'NOT_FOUND', 404, $request);
        $this->audit($request, $context, 'medical_record.consultation.viewed', 'encounter', $id);
        return response()->json(['success' => true, 'data' => ['encounter_id' => (string) $row->encounter_id, 'reference' => $row->encounter_reference, 'occurred_at' => $row->starts_at, 'note_type' => $row->note_type, 'status' => $row->status, 'version' => (int) $row->current_version, 'summary' => ['subjective' => $row->subjective, 'objective' => $row->objective, 'assessment' => $row->assessment, 'plan' => $row->plan]], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function collection(Request $request, string $resource): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $query = match ($resource) {
            'diagnoses' => DB::table('encounter_diagnoses as d')->join('encounters as e', 'e.id', '=', 'd.encounter_id')->whereIn('e.id', $this->releasedEncounterIds($context))->select(['d.id', 'd.diagnosis_type', 'd.description', 'd.certainty_status', 'd.recorded_at']),
            'problems' => DB::table('clinical_problems as p')->where('p.tenant_id', $context['tenant_id'])->whereIn('p.patient_id', $context['patient_ids'])->whereIn('p.status', ['active', 'inactive', 'resolved', 'remission', 'recurrence'])->whereIn('p.id', $this->releasedResourceIds($context, 'problem'))->select(['p.id', 'p.description', 'p.status', 'p.certainty_status', 'p.onset_date', 'p.resolved_at']),
            'allergies' => DB::table('patient_allergies')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->whereIn('id', $this->releasedResourceIds($context, 'patient_allergy'))->select(['id', 'substance', 'category', 'reaction_description', 'severity', 'clinical_status', 'verification_status']),
            'chronic-conditions' => DB::table('chronic_registry_memberships as m')->join('chronic_condition_registries as r', 'r.id', '=', 'm.registry_id')->whereIn('m.patient_id', $context['patient_ids'])->where('r.tenant_id', $context['tenant_id'])->whereIn('m.id', $this->releasedResourceIds($context, 'chronic_condition_membership'))->select(['m.id', 'r.code', 'r.name', 'm.status', 'm.enrolled_at', 'm.exited_at']),
            'treatments' => DB::table('treatment_plans as t')->join('encounters as e', 'e.id', '=', 't.encounter_id')->whereIn('e.id', $this->releasedEncounterIds($context))->select(['t.id', 't.status', 't.objectives', 't.interventions', 't.education', 't.monitoring', 't.review_date', 't.created_at']),
            'immunizations' => DB::table('immunization_records')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->whereIn('id', $this->releasedResourceIds($context, 'immunization'))->select(['id', 'vaccine_name', 'administered_on', 'dose_sequence', 'manufacturer', 'institution', 'verification_status']),
            'procedures' => DB::table('clinical_procedures')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->whereIn('id', $this->releasedResourceIds($context, 'procedure'))->whereIn('status', ['completed', 'performed'])->select(['id', 'description', 'procedure_code', 'status', 'effective_at', 'outcome']),
            default => null,
        };
        if (! $query) return $this->error('Health-record collection is not available.', 'HEALTH_RECORD_RESOURCE_UNKNOWN', 404, $request);
        $query->orderByDesc($resource === 'immunizations' ? 'administered_on' : ($resource === 'procedures' ? 'effective_at' : 'id'));
        $rows = $query->paginate(min(max($request->integer('per_page', 25), 1), 100));
        $data = collect($rows->items());
        $meta = ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]];
        if ($resource === 'allergies' && $data->isEmpty()) $meta['allergy_semantics'] = 'unknown_or_not_recorded';
        return response()->json(['success' => true, 'data' => $data, 'meta' => $meta]);
    }

    public function documents(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $rows = DB::table('clinical_document_versions as v')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'v.id')->where('r.resource_type', 'clinical_document_version')->where('r.release_status', 'released'); })->where('v.tenant_id', $context['tenant_id'])->whereIn('v.patient_id', $context['patient_ids'])->orderByDesc(DB::raw('COALESCE(v.effective_at, v.created_at)'))->paginate(min(max($request->integer('per_page', 25), 1), 100), ['v.id', 'v.document_id', 'v.version', 'v.category', 'v.source_institution', 'v.author_name', 'v.effective_at', 'v.verification_status', 'v.release_status']);
        return response()->json(['success' => true, 'data' => $rows->items(), 'meta' => ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]]);
    }

    public function document(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = DB::table('clinical_document_versions as v')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'v.id')->where('r.resource_type', 'clinical_document_version')->where('r.release_status', 'released'); })->where('v.tenant_id', $context['tenant_id'])->whereIn('v.patient_id', $context['patient_ids'])->where('v.id', $id)->first(['v.id', 'v.document_id', 'v.version', 'v.category', 'v.source_institution', 'v.author_name', 'v.effective_at', 'v.verification_status', 'v.release_status', 'r.released_at']);
        if (! $row) return $this->error('Released medical document not found.', 'NOT_FOUND', 404, $request);
        $this->audit($request, $context, 'medical_document.metadata.viewed', 'clinical_document_version', $id);
        return response()->json(['success' => true, 'data' => ['id' => (string) $row->id, 'document_id' => (string) $row->document_id, 'version' => (int) $row->version, 'category' => $row->category, 'source_institution' => $row->source_institution, 'author_name' => $row->author_name, 'effective_at' => $row->effective_at, 'released_at' => $row->released_at, 'preview_available' => false, 'download_available' => false], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function documentBinary(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        if (! $this->releasedResource($context, 'clinical_document_version', $id)) return $this->error('Released medical document not found.', 'NOT_FOUND', 404, $request);
        return $this->error('Private medical document streaming is not configured for this environment.', 'MEDICAL_DOCUMENT_STREAM_NOT_CONFIGURED', 503, $request);
    }

    public function correctionRequests(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $rows = DB::table('patient_record_correction_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->orderByDesc('created_at')->paginate(min(max($request->integer('per_page', 25), 1), 100));
        return response()->json(['success' => true, 'data' => $rows->items(), 'meta' => ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]]);
    }

    public function createCorrectionRequest(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $data = $request->validate(['patient_id' => ['required', 'uuid'], 'resource_type' => ['required', 'string', 'max:100'], 'resource_reference' => ['required', 'uuid'], 'reason' => ['required', 'string', 'min:5', 'max:2000']]);
        if (! in_array($data['patient_id'], $context['patient_ids'], true)) return $this->error('Patient context is not authorized.', 'PATIENT_CONTEXT_FORBIDDEN', 403, $request);
        $linkId = $context['patient_links'][$data['patient_id']] ?? null;
        if (! $linkId) return $this->error('A migrated patient-account link is required for correction requests.', 'PATIENT_LINK_NOT_MIGRATED', 503, $request);
        $id = (string) Str::uuid();
        DB::table('patient_record_correction_requests')->insert(['id' => $id, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_link_id' => $linkId, 'resource_type' => $data['resource_type'], 'resource_reference' => $data['resource_reference'], 'reason' => $data['reason'], 'status' => 'submitted', 'created_at' => now()]);
        $this->audit($request, $context, 'medical_record.correction_requested', $data['resource_type'], $data['resource_reference']);
        return response()->json(['success' => true, 'message' => 'Correction request submitted for staff review.', 'data' => ['id' => $id, 'status' => 'submitted'] , 'meta' => ['request_id' => $request->header('X-Request-ID')]], 201);
    }

    public function createExport(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $data = $request->validate(['scope' => ['nullable', 'array']]); $id = (string) Str::uuid();
        DB::table('patient_data_export_requests')->insert(['id' => $id, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'scope' => json_encode(['patient_ids' => $context['patient_ids'], 'requested' => $data['scope'] ?? []]), 'status' => 'requested', 'requested_at' => now()]);
        $this->audit($request, $context, 'medical_record.export.requested', 'patient_data_export_request', $id);
        return response()->json(['success' => true, 'message' => 'Export request accepted for authorized processing.', 'data' => ['id' => $id, 'status' => 'requested', 'download_available' => false], 'meta' => ['request_id' => $request->header('X-Request-ID')]], 202);
    }

    public function export(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = DB::table('patient_data_export_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('id', $id)->first();
        if (! $row) return $this->error('Export request not found.', 'NOT_FOUND', 404, $request);
        return response()->json(['success' => true, 'data' => ['id' => (string) $row->id, 'status' => $row->status, 'requested_at' => $row->requested_at, 'completed_at' => $row->completed_at, 'download_available' => false], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function encounterList(Request $request, string $type): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $query = DB::table('encounters as e')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'e.id')->whereIn('r.resource_type', ['encounter', 'opd_encounter'])->where('r.release_status', 'released'); })->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->where('e.tenant_id', $context['tenant_id'])->whereIn('e.patient_id', $context['patient_ids'])->where('e.encounter_type', $type)->whereNotIn('e.status', ['entered_in_error', 'cancelled'])->orderByDesc(DB::raw('COALESCE(e.starts_at, e.created_at)'));
        $rows = $query->paginate(min(max($request->integer('per_page', 25), 1), 100), ['e.id', 'e.encounter_reference', 'e.encounter_type', 'e.status', 'e.starts_at', 'e.ends_at', 'h.id as hospital_id', 'h.name as hospital_name', 'd.name as department_name']);
        return response()->json(['success' => true, 'data' => $rows->items(), 'meta' => ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]]);
    }

    private function encounterDetails(Request $request, string $id, string $type): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = DB::table('encounters as e')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'e.id')->whereIn('r.resource_type', ['encounter', 'opd_encounter'])->where('r.release_status', 'released'); })->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->leftJoin('practitioners as p', 'p.id', '=', 'e.responsible_practitioner_id')->where('e.tenant_id', $context['tenant_id'])->whereIn('e.patient_id', $context['patient_ids'])->where('e.encounter_type', $type)->where('e.id', $id)->whereNotIn('e.status', ['entered_in_error', 'cancelled'])->first(['e.id', 'e.encounter_reference', 'e.encounter_type', 'e.status', 'e.starts_at', 'e.ends_at', 'e.disposition', 'h.id as hospital_id', 'h.name as hospital_name', 'd.name as department_name', 'p.id as practitioner_id', 'p.english_full_name as practitioner_name']);
        if (! $row) return $this->error('Released health record not found.', 'NOT_FOUND', 404, $request);
        return response()->json(['success' => true, 'data' => $row, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function releasedEncounterIds(array $context): array { return DB::table('clinical_record_releases')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->whereIn('resource_type', ['encounter', 'opd_encounter'])->where('release_status', 'released')->pluck('resource_id')->all(); }
    private function releasedResourceIds(array $context, string $type): array { return DB::table('clinical_record_releases')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->where('resource_type', $type)->where('release_status', 'released')->pluck('resource_id')->all(); }
    private function releasedResource(array $context, string $type, string $id): bool { return DB::table('clinical_record_releases')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->where('resource_type', $type)->where('resource_id', $id)->where('release_status', 'released')->exists(); }
    private function audit(Request $request, array $context, string $action, string $resourceType, string $resourceId): void { DB::table('patient_portal_access_events')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'action' => $action, 'resource_type' => $resourceType, 'resource_reference' => $resourceId, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['outcome' => 'success']), 'created_at' => now()]); }
    private function forbidden(Request $request): JsonResponse { return response()->json($this->scope->deny($request), 403); }
    private function error(string $message, string $code, int $status, Request $request): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
}
