<?php

namespace App\Http\Controllers\Api;

use App\Events\PatientQueueUpdated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HospitalQueueController
{
    public function verifyQr(Request $request): JsonResponse
    {
        $data = $request->validate(['qr_value' => ['required', 'string', 'max:240']]);
        $token = preg_replace('/^medicore:\/\/appointment-qr\//', '', (string) $data['qr_value']);
        if (! is_string($token) || strlen($token) < 40) return $this->error('QR credential is invalid.', 'QR_INVALID', 422, $request);
        $digest = hash('sha256', $token);
        $row = DB::table('patient_appointment_qr_tokens as t')->join('appointments as a', 'a.id', '=', 't.appointment_id')->where('t.tenant_id', $request->attributes->get('tenant_id'))->where('t.token_digest', $digest)->first(['t.id as token_id', 't.appointment_id', 't.patient_id', 't.expires_at', 't.revoked_at', 't.consumed_at', 'a.hospital_id', 'a.branch_id', 'a.status', 'a.appointment_reference', 'a.starts_at']);
        if (! $row || ! $this->staffAllowed($request, (string) ($row->hospital_id ?? ''))) return $this->error('QR credential is invalid or not authorized for this hospital.', 'QR_NOT_AUTHORIZED', 403, $request);
        if ($row->revoked_at || $row->consumed_at || now()->greaterThan($row->expires_at)) return $this->error('QR credential is expired or has already been used.', 'QR_EXPIRED_OR_REPLAYED', 409, $request);
        DB::table('patient_appointment_qr_tokens')->where('id', $row->token_id)->update(['last_verified_at' => now(), 'verification_count' => DB::raw('verification_count + 1')]);
        return response()->json(['success' => true, 'data' => ['appointment_id' => (string) $row->appointment_id, 'appointment_reference' => $row->appointment_reference, 'hospital_id' => (string) $row->hospital_id, 'branch_id' => $row->branch_id ? (string) $row->branch_id : null, 'appointment_status' => $row->status, 'scheduled_at' => $row->starts_at, 'patient_reference' => hash('sha256', (string) $row->patient_id)], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function approveCheckIn(Request $request, string $id): JsonResponse
    {
        $row = DB::table('patient_checkin_requests as r')->join('appointments as a', 'a.id', '=', 'r.appointment_id')->where('r.tenant_id', $request->attributes->get('tenant_id'))->where('r.id', $id)->first(['r.*', 'a.hospital_id', 'a.branch_id', 'a.department_id', 'a.service_id', 'a.practitioner_id', 'a.starts_at', 'a.status as appointment_status']);
        if (! $row) return $this->error('Check-in request not found.', 'NOT_FOUND', 404, $request);
        if (! $this->staffAllowed($request, (string) $row->hospital_id)) return $this->error('Hospital staff authorization is required.', 'STAFF_AUTHORIZATION_REQUIRED', 403, $request);
        if ($row->status !== 'pending') return $this->error('Check-in request is no longer pending.', 'INVALID_STATE', 409, $request);
        $result = DB::transaction(function () use ($request, $row): object {
            $requestRow = DB::table('patient_checkin_requests')->where('id', $row->id)->lockForUpdate()->first();
            if (! $requestRow || $requestRow->status !== 'pending') abort(409, 'Check-in request is no longer pending.');
            $appointment = DB::table('appointments')->where('id', $row->appointment_id)->lockForUpdate()->first();
            if (! $appointment || ! in_array($appointment->status, ['requested', 'confirmed'], true)) abort(409, 'Appointment is not eligible for approval.');
            $existingActive = DB::table('queue_entries')->where('appointment_id', $appointment->id)->whereIn('status', ['waiting', 'called', 'recalled', 'deferred'])->lockForUpdate()->first();
            if ($existingActive) abort(409, 'Appointment already has an active queue entry.');
            $queue = $this->findOrCreateQueue($appointment);
            $entry = DB::table('queue_entries')->where('queue_id', $queue->id)->where('appointment_id', $appointment->id)->whereIn('status', ['waiting', 'called', 'recalled', 'deferred'])->lockForUpdate()->first();
            if (! $entry) $entry = $this->issueEntry($queue, $appointment);
            DB::table('patient_checkin_requests')->where('id', $row->id)->update(['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => $request->user()->getAuthIdentifier()]);
            DB::table('appointment_check_ins')->where('appointment_id', $appointment->id)->update(['checked_in_by' => $request->user()->getAuthIdentifier(), 'verification_status' => 'approved']);
            DB::table('appointments')->where('id', $appointment->id)->update(['status' => 'waiting']);
            DB::table('appointment_status_history')->insert(['id' => (string) Str::uuid(), 'appointment_id' => $appointment->id, 'previous_status' => $appointment->status, 'new_status' => 'waiting', 'reason' => 'patient_checkin_approved', 'changed_by' => $request->user()->getAuthIdentifier(), 'created_at' => now()]);
            DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'actor_id' => $request->user()->getAuthIdentifier(), 'tenant_id' => $appointment->tenant_id, 'action' => 'hospital.checkin.approved', 'resource_type' => 'appointment', 'resource_id' => $appointment->id, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['queue_entry_id' => $entry->id]), 'created_at' => now()]);
            return DB::table('queue_entries')->where('id', $entry->id)->first();
        });
        PatientQueueUpdated::dispatch((string) $request->attributes->get('tenant_id'), (string) $row->patient_id, (string) $result->id, 1, 'queue.checked_in');
        return response()->json(['success' => true, 'message' => 'Check-in approved and queue token assigned.', 'data' => ['queue_entry_id' => (string) $result->id, 'token' => $result->token_display, 'status' => $result->status], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function rejectCheckIn(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $row = DB::table('patient_checkin_requests as r')->join('appointments as a', 'a.id', '=', 'r.appointment_id')->where('r.tenant_id', $request->attributes->get('tenant_id'))->where('r.id', $id)->first(['r.*', 'a.hospital_id']);
        if (! $row) return $this->error('Check-in request not found.', 'NOT_FOUND', 404, $request);
        if (! $this->staffAllowed($request, (string) $row->hospital_id)) return $this->error('Hospital staff authorization is required.', 'STAFF_AUTHORIZATION_REQUIRED', 403, $request);
        DB::transaction(function () use ($request, $row, $data): void {
            DB::table('patient_checkin_requests')->where('id', $row->id)->where('status', 'pending')->update(['status' => 'rejected', 'reviewed_at' => now(), 'reviewed_by' => $request->user()->getAuthIdentifier(), 'decision_reason' => $data['reason']]);
            DB::table('appointment_check_ins')->where('appointment_id', $row->appointment_id)->update(['checked_in_by' => $request->user()->getAuthIdentifier(), 'verification_status' => 'rejected']);
            DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'actor_id' => $request->user()->getAuthIdentifier(), 'tenant_id' => $row->tenant_id, 'action' => 'hospital.checkin.rejected', 'resource_type' => 'appointment', 'resource_id' => $row->appointment_id, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['reason' => $data['reason']]), 'created_at' => now()]);
        });
        return response()->json(['success' => true, 'message' => 'Check-in request rejected.', 'data' => ['status' => 'rejected']]);
    }

    public function walkIn(Request $request): JsonResponse
    {
        $data = $request->validate(['queue_id' => ['required', 'uuid'], 'patient_id' => ['required', 'uuid'], 'priority' => ['nullable', 'in:standard,high,urgent']]);
        $tenant = (string) $request->attributes->get('tenant_id');
        $queue = DB::table('queue_definitions')->where('tenant_id', $tenant)->where('id', $data['queue_id'])->first();
        if (! $queue || ! $this->staffAllowed($request, (string) $queue->hospital_id)) return $this->error('Authorized hospital queue is required.', 'QUEUE_AUTHORIZATION_REQUIRED', 403, $request);
        if (! DB::table('patients')->where('tenant_id', $tenant)->where('id', $data['patient_id'])->exists()) return $this->error('Patient is outside the authorized tenant.', 'PATIENT_SCOPE_VIOLATION', 422, $request);
        $entry = DB::transaction(fn () => $this->issueEntry($queue, (object) ['id' => null, 'patient_id' => $data['patient_id'], 'appointment_id' => null], $data['priority'] ?? 'standard'));
        return response()->json(['success' => true, 'message' => 'Authorized walk-in queue token issued.', 'data' => ['id' => (string) $entry->id, 'token' => $entry->token_display, 'status' => $entry->status]] , 201);
    }

    public function transition(Request $request, string $id, string $action): JsonResponse
    {
        $entry = DB::table('queue_entries as qe')->join('queue_definitions as q', 'q.id', '=', 'qe.queue_id')->where('q.tenant_id', $request->attributes->get('tenant_id'))->where('qe.id', $id)->first(['qe.*', 'q.hospital_id']);
        if (! $entry) return $this->error('Queue entry not found.', 'NOT_FOUND', 404, $request);
        if (! $this->staffAllowed($request, (string) $entry->hospital_id)) return $this->error('Hospital staff authorization is required.', 'STAFF_AUTHORIZATION_REQUIRED', 403, $request);
        $next = ['call' => 'called', 'recall' => 'recalled', 'miss' => 'removed', 'requeue' => 'waiting'];
        if (! isset($next[$action]) || ! $this->allowedTransition((string) $entry->status, $next[$action])) return $this->error('Queue state transition is not permitted.', 'INVALID_QUEUE_TRANSITION', 409, $request);
        DB::transaction(function () use ($request, $entry, $next, $action): void {
            DB::table('queue_entries')->where('id', $entry->id)->update(['status' => $next[$action], 'called_at' => $next[$action] === 'called' ? now() : $entry->called_at]);
            DB::table('queue_status_history')->insert(['id' => (string) Str::uuid(), 'queue_entry_id' => $entry->id, 'previous_status' => $entry->status, 'new_status' => $next[$action], 'changed_by' => $request->user()->getAuthIdentifier(), 'reason' => $action, 'created_at' => now()]);
            DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'actor_id' => $request->user()->getAuthIdentifier(), 'tenant_id' => $request->attributes->get('tenant_id'), 'action' => 'hospital.queue.'.$action, 'resource_type' => 'queue_entry', 'resource_id' => $entry->id, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['from' => $entry->status, 'to' => $next[$action]]), 'created_at' => now()]);
        });
        PatientQueueUpdated::dispatch((string) $request->attributes->get('tenant_id'), (string) $entry->patient_id, (string) $entry->id, 1, 'queue.'.$action);
        return response()->json(['success' => true, 'message' => 'Queue entry updated.', 'data' => ['id' => (string) $entry->id, 'status' => $next[$action]]]);
    }

    public function transfer(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['destination_queue_id' => ['required', 'uuid']]);
        $tenant = (string) $request->attributes->get('tenant_id');
        $result = DB::transaction(function () use ($request, $id, $data, $tenant): ?object {
            $source = DB::table('queue_entries as qe')->join('queue_definitions as q', 'q.id', '=', 'qe.queue_id')->where('q.tenant_id', $tenant)->where('qe.id', $id)->lockForUpdate()->first(['qe.*', 'q.hospital_id']);
            $destination = DB::table('queue_definitions')->where('tenant_id', $tenant)->where('id', $data['destination_queue_id'])->lockForUpdate()->first();
            if (! $source || ! $destination || ! $this->staffAllowed($request, (string) $source->hospital_id) || $source->status === 'completed') abort(409, 'Queue transfer is not permitted.');
            $new = $this->issueEntry($destination, (object) ['id' => $source->appointment_id, 'patient_id' => $source->patient_id], (string) $source->priority);
            DB::table('queue_entries')->where('id', $source->id)->update(['status' => 'handed_off']);
            DB::table('queue_status_history')->insert(['id' => (string) Str::uuid(), 'queue_entry_id' => $source->id, 'previous_status' => $source->status, 'new_status' => 'handed_off', 'changed_by' => $request->user()->getAuthIdentifier(), 'reason' => 'transferred_to:'.$destination->id, 'created_at' => now()]);
            return $new;
        });
        if (! $result) return $this->error('Queue transfer failed.', 'QUEUE_TRANSFER_FAILED', 409, $request);
        PatientQueueUpdated::dispatch($tenant, (string) $result->patient_id, (string) $result->id, 1, 'queue.transferred');
        return response()->json(['success' => true, 'message' => 'Queue entry transferred.', 'data' => ['id' => (string) $result->id, 'token' => $result->token_display, 'status' => $result->status]]);
    }

    private function findOrCreateQueue(object $appointment): object
    {
        $queue = DB::table('queue_definitions')->where('tenant_id', $appointment->tenant_id)->where('hospital_id', $appointment->hospital_id)->where('branch_id', $appointment->branch_id)->where('department_id', $appointment->department_id)->where('queue_date', date('Y-m-d', strtotime((string) $appointment->starts_at)))->where('prefix', 'OPD')->lockForUpdate()->first();
        if ($queue) return $queue;
        $id = (string) Str::uuid();
        DB::table('queue_definitions')->insertOrIgnore(['id' => $id, 'tenant_id' => $appointment->tenant_id, 'hospital_id' => $appointment->hospital_id, 'branch_id' => $appointment->branch_id, 'department_id' => $appointment->department_id, 'service_id' => $appointment->service_id, 'practitioner_id' => $appointment->practitioner_id, 'queue_date' => date('Y-m-d', strtotime((string) $appointment->starts_at)), 'prefix' => 'OPD', 'status' => 'open']);
        $queue = DB::table('queue_definitions')->where('tenant_id', $appointment->tenant_id)->where('hospital_id', $appointment->hospital_id)->where('branch_id', $appointment->branch_id)->where('department_id', $appointment->department_id)->where('queue_date', date('Y-m-d', strtotime((string) $appointment->starts_at)))->where('prefix', 'OPD')->lockForUpdate()->first();
        DB::table('queue_sequences')->insertOrIgnore(['queue_id' => $queue->id, 'current_value' => 0]);
        return $queue;
    }

    private function issueEntry(object $queue, object $appointment, string $priority = 'standard'): object
    {
        DB::table('queue_sequences')->where('queue_id', $queue->id)->lockForUpdate()->increment('current_value');
        $number = DB::table('queue_sequences')->where('queue_id', $queue->id)->value('current_value');
        $id = (string) Str::uuid();
        DB::table('queue_entries')->insert(['id' => $id, 'queue_id' => $queue->id, 'appointment_id' => $appointment->appointment_id ?? $appointment->id, 'patient_id' => $appointment->patient_id, 'token_display' => $queue->prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT), 'priority' => $priority, 'status' => 'waiting', 'issued_at' => now()]);
        return DB::table('queue_entries')->where('id', $id)->first();
    }

    private function allowedTransition(string $from, string $to): bool
    {
        return match ($to) { 'called' => in_array($from, ['waiting', 'recalled'], true), 'recalled' => $from === 'called', 'removed' => in_array($from, ['called', 'recalled'], true), 'waiting' => in_array($from, ['removed', 'deferred'], true), default => false };
    }

    private function staffAllowed(Request $request, string $hospitalId): bool
    {
        if ($hospitalId === '') return false;
        return DB::table('user_role_assignments as ura')->join('roles as r', 'r.id', '=', 'ura.role_id')->where('ura.user_id', $request->user()->getAuthIdentifier())->where('ura.tenant_id', $request->attributes->get('tenant_id'))->where('ura.hospital_id', $hospitalId)->whereNotIn(DB::raw('lower(r.name)'), ['patient', 'patient portal', 'portal patient'])->exists();
    }

    private function error(string $message, string $code, int $status, Request $request): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
}
