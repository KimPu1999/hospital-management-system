<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Hospital;
use App\Models\Patient;
use App\Models\Practitioner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The single booking boundary used by staff and verified patient channels.
 * It validates the complete tenant/hospital graph before the transaction and
 * keeps idempotency and conflict handling in one place.
 */
final class AppointmentBookingService
{
    /**
     * @return array{appointment: Appointment, created: bool}
     */
    public function book(string $tenantId, array $data, ?string $userId = null, string $defaultChannel = 'staff', string $status = 'requested'): array
    {
        $this->assertReferences($tenantId, $data);

        return DB::transaction(function () use ($tenantId, $data, $userId, $defaultChannel, $status): array {
            $existing = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $data['idempotency_key'])
                ->first();

            if ($existing) {
                $sameRequest = collect([
                    'patient_id', 'practitioner_id', 'hospital_id', 'branch_id',
                    'department_id', 'service_id',
                ])->every(fn (string $field): bool => (string) ($existing->{$field} ?? '') === (string) ($data[$field] ?? ''))
                    && CarbonImmutable::parse($existing->starts_at)->equalTo(CarbonImmutable::parse($data['starts_at']))
                    && CarbonImmutable::parse($existing->ends_at)->equalTo(CarbonImmutable::parse($data['ends_at']));

                if (! $sameRequest) {
                    abort(409, 'The idempotency key was already used for a different appointment request.');
                }

                return ['appointment' => $existing, 'created' => false];
            }

            $overlap = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->where('practitioner_id', $data['practitioner_id'])
                ->whereNotIn('status', ['cancelled', 'expired', 'no_show'])
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->lockForUpdate()
                ->exists();

            if ($overlap) {
                abort(409, 'The selected appointment time is no longer available.');
            }

            $appointment = Appointment::create([
                ...$data,
                'tenant_id' => $tenantId,
                'appointment_reference' => $data['appointment_reference'] ?? $this->reference(),
                'booking_channel' => $data['booking_channel'] ?? $defaultChannel,
                'appointment_type' => $data['appointment_type'] ?? 'consultation',
                'status' => $status,
                'created_by' => $userId,
            ]);

            return ['appointment' => $appointment, 'created' => true];
        });
    }

    private function assertReferences(string $tenantId, array $data): void
    {
        $patient = Patient::query()->where('tenant_id', $tenantId)->whereKey($data['patient_id'])->first();
        if (! $patient || ($patient->archived_at !== null) || in_array((string) $patient->status, ['archived', 'deceased'], true)) {
            abort(422, 'Patient is not active in the authorized tenant.');
        }

        $hospital = Hospital::query()->where('tenant_id', $tenantId)->whereKey($data['hospital_id'])->first();
        if (! $hospital) {
            abort(422, 'Hospital is outside the authorized tenant.');
        }

        $practitioner = Practitioner::query()->where('tenant_id', $tenantId)->whereKey($data['practitioner_id'])->first();
        if (! $practitioner || $practitioner->status !== 'active') {
            abort(422, 'Practitioner is not active in the authorized tenant.');
        }

        $hasAssignment = DB::table('practitioner_assignments')
            ->where('tenant_id', $tenantId)
            ->where('practitioner_id', $practitioner->id)
            ->where('hospital_id', $hospital->id)
            ->where('status', 'active')
            ->where('starts_on', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString()))
            ->exists();
        if (! $hasAssignment && (string) $practitioner->primary_hospital_id !== (string) $hospital->id) {
            abort(422, 'Practitioner is not assigned to the selected hospital.');
        }

        if (! empty($data['branch_id']) && ! DB::table('branches')->where('id', $data['branch_id'])->where('tenant_id', $tenantId)->where('hospital_id', $hospital->id)->exists()) {
            abort(422, 'Branch is not part of the selected hospital.');
        }

        if (! empty($data['department_id']) && ! DB::table('departments')->where('id', $data['department_id'])->where('tenant_id', $tenantId)->where('hospital_id', $hospital->id)->when($data['branch_id'] ?? null, fn ($query, $branchId) => $query->where('branch_id', $branchId))->exists()) {
            abort(422, 'Department is not part of the selected hospital context.');
        }

        if (! empty($data['service_id']) && ! DB::table('hospital_services')->where('id', $data['service_id'])->where('tenant_id', $tenantId)->where('hospital_id', $hospital->id)->when($data['branch_id'] ?? null, fn ($query, $branchId) => $query->where('branch_id', $branchId))->where('availability_status', 'active')->exists()) {
            abort(422, 'Service is not available in the selected hospital context.');
        }
    }

    private function reference(): string
    {
        return 'APT-'.now()->format('Ymd').'-'.strtoupper(Str::random(10));
    }
}
