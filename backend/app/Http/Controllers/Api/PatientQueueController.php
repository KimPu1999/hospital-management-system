<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PatientQueueController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function eligibility(Request $request, string $appointmentId): JsonResponse
    {
        [$context, $appointment] = $this->appointmentContext($request, $appointmentId);
        if (! $context) return $this->forbidden($request);
        if (! $appointment) return $this->error('Appointment not found.', 'NOT_FOUND', 404, $request);

        $now = now();
        $lead = max((int) env('MEDICORE_PATIENT_CHECKIN_LEAD_MINUTES', 1440), 0);
        $grace = max((int) env('MEDICORE_PATIENT_CHECKIN_GRACE_MINUTES', 120), 0);
        $windowOpen = \Carbon\Carbon::parse($appointment->starts_at)->subMinutes($lead);
        $windowClose = \Carbon\Carbon::parse($appointment->ends_at)->addMinutes($grace);
        $activeStatuses = ['requested', 'confirmed'];
        $reason = null;
        if (! in_array($appointment->status, $activeStatuses, true)) $reason = 'APPOINTMENT_STATUS_NOT_ELIGIBLE';
        elseif ($now->lt($windowOpen) || $now->gt($windowClose)) $reason = 'OUTSIDE_CHECKIN_WINDOW';
        elseif ($this->activeQueueForAppointment($appointment->id)) $reason = 'ALREADY_IN_QUEUE';

        return response()->json([
            'success' => true,
            'data' => [
                'appointment_id' => (string) $appointment->id,
                'eligible' => $reason === null,
                'reason' => $reason,
                'check_in_window' => ['opens_at' => $windowOpen->toIso8601String(), 'closes_at' => $windowClose->toIso8601String()],
                'verification' => 'staff_required',
            ],
            'meta' => ['request_id' => $request->header('X-Request-ID')],
        ]);
    }

    public function requestCheckIn(Request $request, string $appointmentId): JsonResponse
    {
        [$context, $appointment] = $this->appointmentContext($request, $appointmentId);
        if (! $context) return $this->forbidden($request);
        if (! $appointment) return $this->error('Appointment not found.', 'NOT_FOUND', 404, $request);

        $data = $request->validate(['idempotency_key' => ['nullable', 'string', 'max:160']]);
        $key = (string) ($data['idempotency_key'] ?? $request->header('Idempotency-Key') ?? '');
        if ($key === '') return $this->error('An Idempotency-Key is required for check-in requests.', 'IDEMPOTENCY_KEY_REQUIRED', 422, $request);

        $eligibility = $this->eligibilityData($appointment);
        if (! $eligibility['eligible']) return $this->error('Appointment is not eligible for digital check-in.', (string) $eligibility['reason'], 409, $request);

        $patientLinkId = $context['patient_links'][(string) $appointment->patient_id] ?? null;
        $hash = hash('sha256', json_encode(['appointment_id' => $appointment->id, 'patient_id' => $appointment->patient_id], JSON_THROW_ON_ERROR));
        $requestRow = DB::transaction(function () use ($context, $appointment, $patientLinkId, $key, $hash, $request): object {
            $existing = DB::table('patient_checkin_requests')
                ->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])
                ->where('appointment_id', $appointment->id)->where('idempotency_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if (! hash_equals((string) $existing->request_hash, $hash)) abort(409, 'The idempotency key was already used with different data.');
                return $existing;
            }
            $id = (string) Str::uuid();
            DB::table('patient_checkin_requests')->insert([
                'id' => $id, 'tenant_id' => $context['tenant_id'], 'appointment_id' => $appointment->id,
                'portal_account_id' => $context['account_id'], 'patient_link_id' => $patientLinkId,
                'patient_id' => $appointment->patient_id, 'idempotency_key' => $key, 'request_hash' => $hash,
                'status' => 'pending', 'requested_at' => now(),
            ]);
            DB::table('appointment_check_ins')->insertOrIgnore([
                'id' => (string) Str::uuid(), 'appointment_id' => $appointment->id,
                'checked_in_by' => null, 'checked_in_at' => now(), 'verification_status' => 'pending',
            ]);
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(), 'actor_id' => $request->user()->getAuthIdentifier(),
                'tenant_id' => $context['tenant_id'], 'action' => 'patient.checkin.requested',
                'resource_type' => 'appointment', 'resource_id' => $appointment->id,
                'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['verification' => 'staff_required']), 'created_at' => now(),
            ]);
            return DB::table('patient_checkin_requests')->where('id', $id)->first();
        });

        return response()->json(['success' => true, 'message' => 'Check-in request submitted for staff verification.', 'data' => $this->checkInResource($requestRow), 'meta' => ['request_id' => $request->header('X-Request-ID')]], 202);
    }

    public function checkIn(Request $request, string $appointmentId): JsonResponse
    {
        [$context, $appointment] = $this->appointmentContext($request, $appointmentId);
        if (! $context) return $this->forbidden($request);
        if (! $appointment) return $this->error('Appointment not found.', 'NOT_FOUND', 404, $request);
        $row = DB::table('patient_checkin_requests')->where('tenant_id', $context['tenant_id'])->where('portal_account_id', $context['account_id'])->where('appointment_id', $appointment->id)->orderByDesc('requested_at')->first();
        $checkIn = DB::table('appointment_check_ins')->where('appointment_id', $appointment->id)->first();
        return response()->json(['success' => true, 'data' => ['request' => $row ? $this->checkInResource($row) : null, 'verification_status' => $checkIn->verification_status ?? null, 'appointment_status' => $appointment->status, 'queue' => $this->queueResource($this->activeQueueForAppointment($appointment->id))], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function qr(Request $request, string $appointmentId): JsonResponse
    {
        return $this->issueQr($request, $appointmentId, false);
    }

    public function refreshQr(Request $request, string $appointmentId): JsonResponse
    {
        return $this->issueQr($request, $appointmentId, true);
    }

    public function active(Request $request): JsonResponse
    {
        $context = $this->scope->resolve($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->queueQuery($context['tenant_id'])->whereIn('qe.patient_id', $context['patient_ids'])->whereIn('qe.status', ['waiting', 'called', 'recalled', 'deferred'])->orderByDesc('qe.issued_at')->get($this->queueColumns());
        return response()->json(['success' => true, 'data' => $rows->map(fn ($row) => $this->queueResource($row))->values(), 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function details(Request $request, string $queueId): JsonResponse
    {
        $context = $this->scope->resolve($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->queueQuery($context['tenant_id'])->where('qe.id', $queueId)->whereIn('qe.patient_id', $context['patient_ids'])->first($this->queueColumns());
        if (! $row) return $this->error('Queue entry not found.', 'NOT_FOUND', 404, $request);
        return response()->json(['success' => true, 'data' => $this->queueResource($row, true), 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function status(Request $request, string $queueId): JsonResponse
    {
        return $this->details($request, $queueId);
    }

    public function history(Request $request, ?string $queueId = null): JsonResponse
    {
        $context = $this->scope->resolve($request);
        if (! $context) return $this->forbidden($request);
        $query = $this->queueQuery($context['tenant_id'])->whereIn('qe.patient_id', $context['patient_ids'])->whereNotIn('qe.status', ['waiting', 'called', 'recalled', 'deferred'])->orderByDesc('qe.issued_at');
        if ($queueId) $query->where('qe.id', $queueId);
        $rows = $query->paginate(min(max($request->integer('per_page', 25), 1), 100), ['*'], 'page', max($request->integer('page', 1), 1));
        return response()->json(['success' => true, 'data' => collect($rows->items())->map(fn ($row) => $this->queueResource($row))->values(), 'meta' => ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]]);
    }

    private function issueQr(Request $request, string $appointmentId, bool $refresh): JsonResponse
    {
        [$context, $appointment] = $this->appointmentContext($request, $appointmentId);
        if (! $context) return $this->forbidden($request);
        if (! $appointment) return $this->error('Appointment not found.', 'NOT_FOUND', 404, $request);
        $eligibility = $this->eligibilityData($appointment);
        if (! $eligibility['eligible'] && ! $refresh) return $this->error('Appointment is not eligible for a new QR credential.', (string) $eligibility['reason'], 409, $request);
        $active = ! $refresh ? DB::table('patient_appointment_qr_tokens')->where('tenant_id', $context['tenant_id'])->where('appointment_id', $appointment->id)->whereNull('revoked_at')->whereNull('consumed_at')->where('expires_at', '>', now())->latest('issued_at')->first() : null;
        $raw = null;
        if (! $active) {
            $raw = Str::random(72);
            DB::transaction(function () use ($context, $appointment, $raw): void {
                DB::table('patient_appointment_qr_tokens')->where('tenant_id', $context['tenant_id'])->where('appointment_id', $appointment->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                DB::table('patient_appointment_qr_tokens')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $context['tenant_id'], 'appointment_id' => $appointment->id, 'patient_link_id' => $context['patient_links'][(string) $appointment->patient_id] ?? null, 'patient_id' => $appointment->patient_id, 'token_digest' => hash('sha256', $raw), 'issued_at' => now(), 'expires_at' => \Carbon\Carbon::parse($appointment->ends_at)->addHours(6)]);
            });
            $active = DB::table('patient_appointment_qr_tokens')->where('token_digest', hash('sha256', $raw))->first();
        }
        return response()->json(['success' => true, 'data' => ['appointment_id' => (string) $appointment->id, 'qr_value' => $raw ? 'medicore://appointment-qr/'.$raw : null, 'credential_issued_at' => $active->issued_at, 'expires_at' => $active->expires_at, 'refresh_required' => ! $raw], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function appointmentContext(Request $request, string $appointmentId): array
    {
        $context = $this->scope->resolve($request);
        if (! $context) return [null, null];
        $appointment = DB::table('appointments')->where('tenant_id', $context['tenant_id'])->where('id', $appointmentId)->whereIn('patient_id', $context['patient_ids'])->first();
        return [$context, $appointment];
    }

    private function eligibilityData(object $appointment): array
    {
        $now = now(); $lead = max((int) env('MEDICORE_PATIENT_CHECKIN_LEAD_MINUTES', 1440), 0); $grace = max((int) env('MEDICORE_PATIENT_CHECKIN_GRACE_MINUTES', 120), 0);
        $reason = null;
        if (! in_array($appointment->status, ['requested', 'confirmed'], true)) $reason = 'APPOINTMENT_STATUS_NOT_ELIGIBLE';
        elseif ($now->lt(Carbon\Carbon::parse($appointment->starts_at)->subMinutes($lead)) || $now->gt(Carbon\Carbon::parse($appointment->ends_at)->addMinutes($grace))) $reason = 'OUTSIDE_CHECKIN_WINDOW';
        elseif ($this->activeQueueForAppointment($appointment->id)) $reason = 'ALREADY_IN_QUEUE';
        return ['eligible' => $reason === null, 'reason' => $reason];
    }

    private function activeQueueForAppointment(string $appointmentId): ?object
    {
        return $this->queueQuery(null)->where('qe.appointment_id', $appointmentId)->whereIn('qe.status', ['waiting', 'called', 'recalled', 'deferred'])->first($this->queueColumns());
    }

    private function queueResource(?object $row, bool $withHistory = false): ?array
    {
        if (! $row) return null;
        $status = (string) ($row->queue_status ?? $row->status ?? 'unknown');
        $position = null; $ahead = null;
        if (in_array($status, ['waiting', 'recalled', 'deferred'], true)) {
            $position = $this->position($row); $ahead = $position === null ? null : max($position - 1, 0);
        }
        $resource = ['id' => (string) ($row->queue_entry_id ?? $row->id), 'token' => $row->token_display, 'status' => $status, 'position' => $position, 'patients_ahead' => $ahead, 'estimated_wait' => ['available' => false, 'status' => 'insufficient_authoritative_capacity_data'], 'updated_at' => $row->issued_at, 'hospital' => ['id' => (string) $row->hospital_id, 'name' => $row->hospital_name], 'branch' => $row->branch_id ? ['id' => (string) $row->branch_id, 'name' => $row->branch_name] : null, 'department' => $row->department_id ? ['id' => (string) $row->department_id, 'name' => $row->department_name] : null, 'appointment' => $row->appointment_id ? ['id' => (string) $row->appointment_id, 'reference' => $row->appointment_reference, 'starts_at' => $row->appointment_starts_at] : null];
        if ($withHistory) $resource['history'] = DB::table('queue_status_history')->where('queue_entry_id', $row->queue_entry_id ?? $row->id)->orderBy('created_at')->get(['previous_status', 'new_status', 'reason', 'created_at']);
        return $resource;
    }

    private function position(object $row): ?int
    {
        if (! isset($row->queue_id, $row->issued_at)) return null;
        $rank = fn ($query) => $query->selectRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END");
        $currentPriority = $row->priority === 'urgent' ? 0 : ($row->priority === 'high' ? 1 : 2);
        $count = DB::table('queue_entries')->where('queue_id', $row->queue_id)->whereIn('status', ['waiting', 'called', 'recalled', 'deferred'])->where(function ($q) use ($currentPriority, $row): void {
            $q->whereRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END < ?", [$currentPriority])->orWhere(function ($same) use ($currentPriority, $row): void { $same->whereRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END = ?", [$currentPriority])->where('issued_at', '<', $row->issued_at); });
        })->count();
        return $count + 1;
    }

    private function queueColumns(): array
    {
        return ['qe.id as queue_entry_id', 'qe.queue_id', 'qe.appointment_id', 'qe.patient_id', 'qe.token_display', 'qe.priority', 'qe.status as queue_status', 'qe.issued_at', 'qe.called_at', 'q.hospital_id', 'q.branch_id', 'q.department_id', 'q.status as definition_status', 'h.name as hospital_name', 'b.name as branch_name', 'd.name as department_name', 'a.appointment_reference', 'a.starts_at as appointment_starts_at'];
    }

    private function queueQuery(?string $tenantId)
    {
        $query = DB::table('queue_entries as qe')->join('queue_definitions as q', 'q.id', '=', 'qe.queue_id')->leftJoin('appointments as a', 'a.id', '=', 'qe.appointment_id')->leftJoin('hospitals as h', 'h.id', '=', 'q.hospital_id')->leftJoin('branches as b', 'b.id', '=', 'q.branch_id')->leftJoin('departments as d', 'd.id', '=', 'q.department_id');
        if ($tenantId !== null) $query->where('q.tenant_id', $tenantId);
        return $query;
    }

    private function checkInResource(object $row): array { return ['id' => (string) $row->id, 'appointment_id' => (string) $row->appointment_id, 'status' => $row->status, 'requested_at' => $row->requested_at, 'verification' => 'staff_required']; }
    private function forbidden(Request $request): JsonResponse { return response()->json($this->scope->deny($request), 403); }
    private function error(string $message, string $code, int $status, Request $request): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
}
