<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PatientMedicationController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function overview(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $released = $this->releasedPrescriptions($context);
        return $this->ok($request, [
            'availability' => 'available',
            'release_policy' => 'explicit_release_required',
            'counts' => [
                'current_prescriptions' => (clone $released)->whereNotIn('p.status', ['expired'])->count(),
                'released_prescriptions' => (clone $released)->count(),
                'patient_medication_logs' => DB::table('patient_medication_logs')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->count(),
            ],
            'schedule' => ['available' => false, 'reason' => 'STRUCTURED_MEDICATION_SCHEDULE_NOT_PUBLISHED'],
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        return $this->collection($request, $this->releasedPrescriptions($context)->whereNotIn('p.status', ['expired']), 'No released current prescriptions are available.');
    }

    public function prescriptions(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        return $this->collection($request, $this->releasedPrescriptions($context), 'No released prescriptions are available.');
    }

    public function prescriptionHistory(Request $request): JsonResponse
    {
        return $this->prescriptions($request);
    }

    public function details(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->releasedPrescriptions($context)->where('p.id', $id)->first();
        if (! $row) return $this->error($request, 'Released prescription not found.', 'NOT_FOUND', 404);
        $items = DB::table('prescription_items as i')->leftJoin('medication_products as m', 'm.id', '=', 'i.product_id')->where('i.prescription_id', $id)->orderBy('i.created_at')->get([
            'i.id', 'i.product_id', 'i.medication_text', 'i.instructions', 'i.quantity', 'i.quantity_unit', 'i.route', 'i.frequency', 'i.duration', 'i.refills', 'i.status',
            'm.generic_name', 'm.brand_name', 'm.strength', 'm.dosage_form', 'm.unit as product_unit',
        ]);
        $this->audit($request, $context, 'medication.prescription.viewed', 'prescription', $id);
        return $this->ok($request, ['id' => (string) $row->id, 'prescription_number' => $row->prescription_number, 'status' => $row->status, 'version' => (int) $row->version, 'signed_at' => $row->signed_at, 'released_at' => $row->released_at, 'items' => $items, 'advice' => 'Medication instructions are shown as published by the care team. Do not change dose or schedule in the portal.']);
    }

    public function schedule(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        return $this->ok($request, ['available' => false, 'occurrences' => [], 'reason' => 'STRUCTURED_MEDICATION_SCHEDULE_NOT_PUBLISHED', 'message' => 'The published prescription does not include a verified structured schedule.']);
    }

    public function reminderPreferences(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $patientId = $request->query('patient_id', $context['patient_ids'][0]);
        if (! in_array($patientId, $context['patient_ids'], true)) return $this->error($request, 'Patient context is not authorized.', 'PATIENT_CONTEXT_FORBIDDEN', 403);
        $row = DB::table('patient_medication_reminder_preferences')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('patient_id', $patientId)->first();
        return $this->ok($request, $row ? ['id' => (string) $row->id, 'patient_id' => (string) $row->patient_id, 'enabled' => (bool) $row->enabled, 'channels' => json_decode($row->channels, true) ?: [], 'quiet_hours' => json_decode($row->quiet_hours, true) ?: [], 'timezone' => $row->timezone, 'version' => (int) $row->version] : ['patient_id' => $patientId, 'enabled' => false, 'channels' => [], 'quiet_hours' => [], 'timezone' => null, 'version' => 0, 'availability' => 'not_configured']);
    }

    public function updateReminderPreferences(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $data = $request->validate(['patient_id' => ['required', 'uuid'], 'enabled' => ['required', 'boolean'], 'channels' => ['nullable', 'array'], 'channels.*' => ['string', 'in:push,email,sms'], 'quiet_hours' => ['nullable', 'array'], 'timezone' => ['nullable', 'string', 'max:80']]);
        if (! in_array($data['patient_id'], $context['patient_ids'], true)) return $this->error($request, 'Patient context is not authorized.', 'PATIENT_CONTEXT_FORBIDDEN', 403);
        $existing = DB::table('patient_medication_reminder_preferences')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('patient_id', $data['patient_id'])->first();
        $values = ['enabled' => $data['enabled'], 'channels' => json_encode($data['channels'] ?? []), 'quiet_hours' => json_encode($data['quiet_hours'] ?? []), 'timezone' => $data['timezone'] ?? null, 'version' => $existing ? $existing->version + 1 : 1, 'updated_at' => now()];
        if ($existing) DB::table('patient_medication_reminder_preferences')->where('id', $existing->id)->update($values);
        else DB::table('patient_medication_reminder_preferences')->insert(array_merge($values, ['id' => (string) Str::uuid(), 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $data['patient_id'], 'created_at' => now()]));
        $this->audit($request, $context, 'medication.reminder_preferences.updated', 'patient', $data['patient_id']);
        return response()->json(['success' => true, 'message' => 'Reminder preferences saved. They do not confirm that a medication was taken.', 'data' => $values, 'meta' => ['request_id' => $request->header('X-Request-ID')]], 200);
    }

    public function logs(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = DB::table('patient_medication_logs')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->whereIn('patient_id', $context['patient_ids'])->orderByDesc('reported_at')->paginate($this->perPage($request));
        return $this->paginated($request, $rows->items(), $rows);
    }

    public function createLog(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $data = $request->validate(['patient_id' => ['required', 'uuid'], 'prescription_item_id' => ['nullable', 'uuid'], 'reported_status' => ['required', 'in:taken,not_taken,unsure'], 'reported_at' => ['required', 'date'], 'occurrence_reference' => ['nullable', 'string', 'max:160'], 'note' => ['nullable', 'string', 'max:2000']]);
        if (! in_array($data['patient_id'], $context['patient_ids'], true)) return $this->error($request, 'Patient context is not authorized.', 'PATIENT_CONTEXT_FORBIDDEN', 403);
        $key = $request->header('Idempotency-Key');
        if (! $key) return $this->error($request, 'Idempotency-Key is required.', 'IDEMPOTENCY_KEY_REQUIRED', 400);
        if (! empty($data['prescription_item_id']) && ! $this->releasedItem($context, $data['patient_id'], $data['prescription_item_id'])) return $this->error($request, 'The prescription item is not released for this patient.', 'NOT_FOUND', 404);
        $existing = DB::table('patient_medication_logs')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('idempotency_key', $key)->first();
        if ($existing) return $this->ok($request, $existing, 200, 'The medication log was already recorded.');
        $id = (string) Str::uuid();
        DB::table('patient_medication_logs')->insert(['id' => $id, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $data['patient_id'], 'prescription_item_id' => $data['prescription_item_id'] ?? null, 'prescription_version' => $this->itemVersion($context, $data['prescription_item_id'] ?? null), 'occurrence_reference' => $data['occurrence_reference'] ?? null, 'reported_status' => $data['reported_status'], 'reported_at' => $data['reported_at'], 'note' => $data['note'] ?? null, 'idempotency_key' => $key, 'created_at' => now()]);
        $this->audit($request, $context, 'medication.patient_statement.created', 'patient_medication_log', $id);
        return response()->json(['success' => true, 'message' => 'Your medication statement was recorded for your own history. It does not write to eMAR or prove administration.', 'data' => ['id' => $id, 'status' => 'recorded'], 'meta' => ['request_id' => $request->header('X-Request-ID')]], 201);
    }

    public function correction(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $data = $request->validate(['corrected_status' => ['nullable', 'in:taken,not_taken,unsure'], 'corrected_reported_at' => ['nullable', 'date'], 'reason' => ['required', 'string', 'min:3', 'max:1000']]);
        $log = DB::table('patient_medication_logs')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->whereIn('patient_id', $context['patient_ids'])->where('id', $id)->first();
        if (! $log) return $this->error($request, 'Medication log not found.', 'NOT_FOUND', 404);
        DB::table('patient_medication_log_corrections')->insert(['id' => (string) Str::uuid(), 'log_id' => $id, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'corrected_status' => $data['corrected_status'] ?? null, 'corrected_reported_at' => $data['corrected_reported_at'] ?? null, 'reason' => $data['reason'], 'created_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Correction submitted to the patient statement history.', 'data' => ['log_id' => $id, 'status' => 'correction_recorded'], 'meta' => ['request_id' => $request->header('X-Request-ID')]], 201);
    }

    public function adherence(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = DB::table('patient_medication_logs')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->whereIn('patient_id', $context['patient_ids'])->select('reported_status', DB::raw('count(*) as total'))->groupBy('reported_status')->get();
        return $this->ok($request, ['available' => $rows->isNotEmpty(), 'counts' => $rows->pluck('total', 'reported_status'), 'percentage' => null, 'reason' => 'A verified denominator and schedule are not available; no adherence percentage is inferred.']);
    }

    public function refillEligibility(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $prescription = $this->releasedPrescriptions($context)->where('p.id', $id)->first();
        if (! $prescription) return $this->error($request, 'Released prescription not found.', 'NOT_FOUND', 404);
        $eligible = DB::table('prescription_items')->where('prescription_id', $id)->where('status', 'active')->where('refills', '>', 0)->exists();
        $pending = DB::table('patient_medication_refill_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('prescription_id', $id)->whereIn('status', ['submitted', 'under_review', 'additional_info', 'approved'])->exists();
        return $this->ok($request, ['prescription_id' => $id, 'eligible' => $eligible && ! $pending, 'reason' => ! $eligible ? 'NO_REFILLS_REMAINING_OR_ITEM_UNAVAILABLE' : ($pending ? 'PENDING_REFILL_REQUEST_EXISTS' : null), 'pending_request' => $pending]);
    }

    public function createRefillRequest(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $data = $request->validate(['patient_id' => ['required', 'uuid'], 'reason' => ['nullable', 'string', 'max:2000']]);
        if (! in_array($data['patient_id'], $context['patient_ids'], true)) return $this->error($request, 'Patient context is not authorized.', 'PATIENT_CONTEXT_FORBIDDEN', 403);
        $prescription = $this->releasedPrescriptions($context)->where('p.id', $id)->first();
        if (! $prescription) return $this->error($request, 'Released prescription not found.', 'NOT_FOUND', 404);
        if (! DB::table('prescription_items')->where('prescription_id', $id)->where('status', 'active')->where('refills', '>', 0)->exists()) return $this->error($request, 'This prescription is not eligible for a refill request.', 'REFILL_NOT_ELIGIBLE', 409);
        $key = $request->header('Idempotency-Key');
        if (! $key) return $this->error($request, 'Idempotency-Key is required.', 'IDEMPOTENCY_KEY_REQUIRED', 400);
        $existing = DB::table('patient_medication_refill_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('idempotency_key', $key)->first();
        if ($existing) return $this->ok($request, $existing, 200, 'The refill request was already submitted.');
        $idempotent = (string) Str::uuid();
        try { DB::table('patient_medication_refill_requests')->insert(['id' => $idempotent, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $data['patient_id'], 'prescription_id' => $id, 'prescription_version' => $prescription->version, 'idempotency_key' => $key, 'status' => 'submitted', 'reason' => $data['reason'] ?? null, 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $exception) { return $this->error($request, 'A pending refill request already exists or could not be accepted.', 'REFILL_REQUEST_CONFLICT', 409); }
        $this->audit($request, $context, 'medication.refill.requested', 'prescription', $id);
        return response()->json(['success' => true, 'message' => 'Refill request submitted for staff review. No prescription, dispense, stock or payment was created.', 'data' => ['id' => $idempotent, 'status' => 'submitted'], 'meta' => ['request_id' => $request->header('X-Request-ID')]], 202);
    }

    public function refills(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = DB::table('patient_medication_refill_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->orderByDesc('created_at')->paginate($this->perPage($request));
        return $this->paginated($request, $rows->items(), $rows);
    }

    public function refillDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = DB::table('patient_medication_refill_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('id', $id)->first();
        return $row ? $this->ok($request, $row) : $this->error($request, 'Refill request not found.', 'NOT_FOUND', 404);
    }

    public function pharmacyOrders(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = DB::table('dispensing_transactions as d')->join('prescriptions as p', 'p.id', '=', 'd.prescription_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'p.id')->where('r.resource_type', 'prescription')->where('r.release_status', 'released'); })->where('d.tenant_id', $context['tenant_id'])->whereIn('p.patient_id', $context['patient_ids'])->whereNotIn('d.status', ['cancelled'])->orderByDesc('d.created_at')->paginate($this->perPage($request), ['d.id', 'd.prescription_id', 'd.status', 'd.created_at']);
        return $this->paginated($request, $rows->items(), $rows);
    }

    public function pharmacyOrderDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = DB::table('dispensing_transactions as d')->join('prescriptions as p', 'p.id', '=', 'd.prescription_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'p.id')->where('r.resource_type', 'prescription')->where('r.release_status', 'released'); })->where('d.tenant_id', $context['tenant_id'])->whereIn('p.patient_id', $context['patient_ids'])->where('d.id', $id)->first(['d.id', 'd.prescription_id', 'd.status', 'd.created_at']);
        return $row ? $this->ok($request, $row) : $this->error($request, 'Released pharmacy order not found.', 'NOT_FOUND', 404);
    }

    public function document(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->releasedPrescriptions($context)->where('p.id', $id)->exists()) return $this->error($request, 'Released prescription not found.', 'NOT_FOUND', 404);
        return $this->error($request, 'Private prescription document streaming is not configured for this environment.', 'PRESCRIPTION_DOCUMENT_STREAM_NOT_CONFIGURED', 503);
    }

    public function qr(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $prescription = $this->releasedPrescriptions($context)->where('p.id', $id)->first();
        if (! $prescription) return $this->error($request, 'Released prescription not found.', 'NOT_FOUND', 404);
        $raw = Str::random(48); $tokenId = (string) Str::uuid();
        DB::table('patient_secure_qr_tokens')->insert(['id' => $tokenId, 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'patient_id' => $prescription->patient_id, 'purpose' => 'prescription', 'resource_id' => $id, 'resource_version' => (string) $prescription->version, 'token_digest' => hash('sha256', $raw), 'issued_at' => now(), 'expires_at' => now()->addMinutes(10)]);
        return $this->ok($request, ['token' => $raw, 'token_id' => $tokenId, 'purpose' => 'prescription', 'expires_at' => now()->addMinutes(10)->toISOString(), 'contains_phi' => false]);
    }

    private function releasedPrescriptions(array $context)
    {
        return DB::table('prescriptions as p')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'p.id')->where('r.resource_type', 'prescription')->where('r.release_status', 'released'); })->where('p.tenant_id', $context['tenant_id'])->whereIn('p.patient_id', $context['patient_ids'])->whereNotNull('p.signed_at')->whereNull('p.cancelled_at')->whereNotIn('p.status', ['draft', 'cancelled'])->select(['p.id', 'p.patient_id', 'p.prescription_number', 'p.status', 'p.version', 'p.signed_at', 'p.updated_at', 'r.released_at'])->distinct();
    }

    private function releasedItem(array $context, string $patientId, string $itemId): bool
    {
        return DB::table('prescription_items as i')->join('prescriptions as p', 'p.id', '=', 'i.prescription_id')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'p.id')->where('r.resource_type', 'prescription')->where('r.release_status', 'released'); })->where('p.tenant_id', $context['tenant_id'])->where('p.patient_id', $patientId)->where('i.id', $itemId)->whereNotNull('p.signed_at')->exists();
    }

    private function itemVersion(array $context, ?string $itemId): ?int
    {
        if (! $itemId) return null;
        $row = DB::table('prescription_items as i')->join('prescriptions as p', 'p.id', '=', 'i.prescription_id')->where('p.tenant_id', $context['tenant_id'])->where('i.id', $itemId)->first('p.version');
        return $row?->version;
    }

    private function collection(Request $request, $query, string $empty): JsonResponse
    {
        $rows = $query->orderByDesc('p.signed_at')->paginate($this->perPage($request), ['p.id', 'p.patient_id', 'p.prescription_number', 'p.status', 'p.version', 'p.signed_at', 'p.updated_at', 'r.released_at']);
        return $this->paginated($request, $rows->items(), $rows, ['empty_message' => $empty]);
    }

    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
    private function paginated(Request $request, mixed $data, mixed $rows, array $extra = []): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => array_merge(['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]], $extra)]); }
    private function ok(Request $request, mixed $data, int $status = 200, ?string $message = null): JsonResponse { return response()->json(array_filter(['success' => true, 'message' => $message, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]], static fn ($value) => $value !== null), $status); }
    private function error(Request $request, string $message, string $code, int $status): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function forbidden(Request $request): JsonResponse { return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403); }
    private function audit(Request $request, array $context, string $action, string $type, string $id): void { DB::table('patient_portal_access_events')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'action' => $action, 'resource_type' => $type, 'resource_reference' => $id, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['outcome' => 'success']), 'created_at' => now()]); }
}
