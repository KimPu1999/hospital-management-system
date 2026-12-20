<?php

namespace App\Http\Controllers\Api;

use App\Events\AppointmentUpdated;
use App\Models\Appointment;
use App\Models\Hospital;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $query = Appointment::query()->where('tenant_id', $tenantId)->with(['patient.currentName', 'practitioner'])->orderBy('starts_at');
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        if ($request->filled('practitioner_id')) $query->where('practitioner_id', $request->string('practitioner_id')->toString());
        if ($request->filled('patient_id')) $query->where('patient_id', $request->string('patient_id')->toString());
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('appointment_reference', 'ilike', '%'.$request->string('search')->toString().'%')->orWhere('reason', 'ilike', '%'.$request->string('search')->toString().'%'));
        if ($request->filled('date_from')) $query->where('starts_at', '>=', $request->date('date_from')->startOfDay());
        if ($request->filled('date_to')) $query->where('starts_at', '<=', $request->date('date_to')->endOfDay());
        $appointments = $query->paginate(min(max($request->integer('per_page', 25), 1), 100));
        return response()->json([
            'success' => true,
            'message' => 'Appointments retrieved',
            'data' => $appointments->items(),
            'meta' => ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $appointments->currentPage(), 'per_page' => $appointments->perPage(), 'total' => $appointments->total(), 'last_page' => $appointments->lastPage()]],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $data = $request->validate(['appointment_reference' => ['required', 'string', 'max:80'], 'patient_id' => ['required', 'uuid'], 'practitioner_id' => ['required', 'uuid'], 'hospital_id' => ['required', 'uuid'], 'branch_id' => ['nullable', 'uuid'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'booking_channel' => ['required', 'string', 'max:24'], 'appointment_type' => ['sometimes', 'string', 'max:24'], 'reason' => ['nullable', 'string'], 'idempotency_key' => ['required', 'string', 'max:120']]);
        $this->assertTenantRecords($tenantId, $data);
        [$appointment, $created] = DB::transaction(function () use ($tenantId, $data): array {
            $existing = Appointment::query()->where('tenant_id', $tenantId)->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) return [$existing, false];
            $overlap = Appointment::query()->where('tenant_id', $tenantId)->where('practitioner_id', $data['practitioner_id'])->whereNotIn('status', ['cancelled', 'expired', 'no_show'])->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->lockForUpdate()->exists();
            if ($overlap) abort(409, 'Practitioner has an overlapping appointment');
            return [Appointment::create($data + ['tenant_id' => $tenantId]), true];
        });
        if ($created) event(new AppointmentUpdated($tenantId, (string) $appointment->hospital_id, (string) $appointment->id, 1, 'appointment.created'));
        return response()->json(['success' => true, 'message' => 'Appointment created', 'data' => $appointment, 'meta' => ['request_id' => $request->header('X-Request-ID')]], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $appointment = Appointment::query()->where('tenant_id', $tenantId)->with(['patient.currentName', 'practitioner', 'hospital', 'branch'])->find($id);
        if (! $appointment) return $this->notFound($request);
        return response()->json(['success' => true, 'message' => 'Appointment retrieved', 'data' => $appointment, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $data = $request->validate(['starts_at' => ['sometimes', 'date'], 'ends_at' => ['sometimes', 'date', 'after:starts_at'], 'reason' => ['sometimes', 'nullable', 'string'], 'appointment_type' => ['sometimes', 'string', 'max:24']]);
        $appointment = DB::transaction(function () use ($tenantId, $id, $data, $request) {
            $appointment = Appointment::where('tenant_id', $tenantId)->lockForUpdate()->find($id);
            if (!$appointment) return null;
            if (in_array($appointment->status, ['cancelled', 'completed', 'no_show', 'expired'], true)) abort(409, 'Appointment cannot be edited in its current state');
            if (isset($data['starts_at'], $data['ends_at'])) {
                $overlap = Appointment::where('tenant_id', $tenantId)->where('practitioner_id', $appointment->practitioner_id)->where('id', '<>', $appointment->id)->whereNotIn('status', ['cancelled', 'expired', 'no_show'])->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->lockForUpdate()->exists();
                if ($overlap) abort(409, 'Practitioner has an overlapping appointment');
            }
            $before = $appointment->status; $appointment->fill($data); if (isset($data['starts_at'])) $appointment->status = 'rescheduled'; $appointment->save();
            DB::table('appointment_status_history')->insert(['appointment_id'=>$appointment->id,'previous_status'=>$before,'new_status'=>$appointment->status,'reason'=>$request->string('reason')->toString() ?: 'Appointment updated','changed_by'=>optional($request->user())->getAuthIdentifier(),'created_at'=>now()]);
            return $appointment->fresh(['patient.currentName', 'practitioner']);
        });
        if (!$appointment) return $this->notFound($request);
        event(new AppointmentUpdated($tenantId, (string) $appointment->hospital_id, (string) $appointment->id, (int) ($appointment->updated_at?->timestamp ?? 1), 'appointment.updated'));
        return response()->json(['success'=>true,'message'=>'Appointment updated','data'=>$appointment,'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
    }

    public function transition(Request $request, string $id, string $status): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        if (! in_array($status, ['confirmed', 'cancelled', 'checked_in'], true)) return response()->json(['success' => false, 'message' => 'Unsupported appointment transition', 'code' => 'INVALID_STATE_TRANSITION'], 422);
        $appointment = DB::transaction(function () use ($tenantId, $id, $status, $request) {
            $appointment = Appointment::query()->where('tenant_id', $tenantId)->lockForUpdate()->find($id);
            if (! $appointment) return null;
            if (in_array($appointment->status, ['cancelled', 'completed', 'expired'], true)) abort(409, 'Appointment cannot transition from its current state');
            $previous = $appointment->status;
            $appointment->update(['status' => $status]);
            DB::table('appointment_status_history')->insert(['appointment_id' => $appointment->id, 'previous_status' => $previous, 'new_status' => $status, 'reason' => $request->string('reason')->toString() ?: null, 'changed_by' => optional($request->user())->getAuthIdentifier(), 'created_at' => now()]);
            return $appointment->fresh();
        });
        if (! $appointment) return $this->notFound($request);
        event(new AppointmentUpdated($tenantId, (string) $appointment->hospital_id, (string) $appointment->id, (int) ($appointment->updated_at?->timestamp ?? 1), 'appointment.updated'));
        return response()->json(['success' => true, 'message' => 'Appointment status updated', 'data' => $appointment, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function assertTenantRecords(string $tenantId, array $data): void
    {
        if (! Patient::where('tenant_id', $tenantId)->whereKey($data['patient_id'])->exists() || ! Practitioner::where('tenant_id', $tenantId)->whereKey($data['practitioner_id'])->exists() || ! Hospital::where('tenant_id', $tenantId)->whereKey($data['hospital_id'])->exists()) abort(422, 'Referenced records are outside the authorized tenant');
    }
    private function contextRequired(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Authorized tenant context is required', 'code' => 'TENANT_CONTEXT_REQUIRED', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 403); }
    private function notFound(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Appointment not found', 'code' => 'NOT_FOUND', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 404); }
}
