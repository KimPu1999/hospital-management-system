<?php

namespace App\Http\Controllers\Api;

use App\Models\Patient;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $perPage = min(max($request->integer('per_page', 25), 1), 100);
        $query = Patient::query()->where('tenant_id', $tenantId)->with(['currentName', 'demographics']);
        $this->applyFilters($query, $request);
        $patients = $query->orderByDesc('created_at')->paginate($perPage);
        return response()->json(['success' => true, 'message' => 'Patients retrieved', 'data' => $patients->items(), 'meta' => $this->pagination($request, $patients)]);
    }

    public function search(Request $request): JsonResponse { return $this->index($request); }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $validated = $request->validate([
            'preferred_language' => ['sometimes', 'string', 'max:10'], 'status' => ['sometimes', 'in:active,temporary,inactive,deceased,archived'],
            'english_full_name' => ['required_without:myanmar_full_name', 'nullable', 'string', 'max:200'], 'myanmar_full_name' => ['required_without:english_full_name', 'nullable', 'string', 'max:200'],
            'preferred_name' => ['nullable', 'string', 'max:160'], 'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'], 'birth_date_precision' => ['nullable', 'in:exact,estimated,unknown'],
            'sex_at_birth' => ['nullable', 'string', 'max:32'], 'gender_identity' => ['nullable', 'string', 'max:64'], 'nationality' => ['nullable', 'string', 'max:80'],
            'contacts' => ['sometimes', 'array'], 'contacts.*.contact_type' => ['required_with:contacts', 'string', 'max:20'], 'contacts.*.value' => ['required_with:contacts', 'string', 'max:255'],
        ]);
        $patient = DB::transaction(function () use ($tenantId, $validated, $request): Patient {
            $sequence = DB::table('patient_mrn_sequences')->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (!$sequence) { DB::table('patient_mrn_sequences')->insert(['tenant_id' => $tenantId, 'next_value' => 2, 'updated_at' => now()]); $number = 1; }
            else { $number = (int) $sequence->next_value; DB::table('patient_mrn_sequences')->where('tenant_id', $tenantId)->update(['next_value' => $number + 1, 'updated_at' => now()]); }
            $patient = new Patient(['tenant_id' => $tenantId, 'canonical_mrn' => 'MRN-'.str_pad((string) $number, 8, '0', STR_PAD_LEFT), 'preferred_language' => $validated['preferred_language'] ?? 'en', 'status' => $validated['status'] ?? 'active']);
            $patient->save();
            DB::table('patient_names')->insert(['id' => Str::uuid(), 'patient_id' => $patient->id, 'name_type' => 'legal', 'english_full_name' => $validated['english_full_name'] ?? null, 'myanmar_full_name' => $validated['myanmar_full_name'] ?? null, 'preferred_name' => $validated['preferred_name'] ?? null, 'is_current' => true, 'valid_from' => now()]);
            DB::table('patient_demographics')->insert(['patient_id' => $patient->id, 'date_of_birth' => $validated['date_of_birth'] ?? null, 'birth_date_precision' => $validated['birth_date_precision'] ?? 'unknown', 'sex_at_birth' => $validated['sex_at_birth'] ?? null, 'gender_identity' => $validated['gender_identity'] ?? null, 'nationality' => $validated['nationality'] ?? null, 'updated_at' => now()]);
            foreach ($validated['contacts'] ?? [] as $contact) DB::table('patient_contacts')->insert(['id' => Str::uuid(), 'patient_id' => $patient->id, 'contact_type' => $contact['contact_type'], 'value_original' => $contact['value'], 'value_normalized' => mb_strtolower(trim($contact['value'])), 'is_primary' => (bool) ($contact['is_primary'] ?? false), 'preferred' => (bool) ($contact['preferred'] ?? false), 'verification_status' => 'unverified', 'created_at' => now()]);
            return $patient;
        });
        return response()->json(['success' => true, 'message' => 'Patient registered', 'data' => $patient->load(['currentName', 'demographics']), 'meta' => ['request_id' => $request->header('X-Request-ID')]], 201);
    }

    public function temporaryRegistration(Request $request): JsonResponse { return $this->store($request); }

    public function show(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $patient = Patient::query()->where('tenant_id', $tenantId)->with(['appointments', 'encounters', 'currentName', 'demographics', 'contacts', 'emergencyContacts'])->find($id);
        if ($patient === null) return $this->notFound($request);
        return response()->json(['success' => true, 'message' => 'Patient retrieved', 'data' => $patient, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $patient = Patient::query()->where('tenant_id', $tenantId)->find($id);
        if ($patient === null) return $this->notFound($request);
        $data = $request->validate(['preferred_language' => ['sometimes', 'string', 'max:10'], 'status' => ['sometimes', 'in:active,temporary,inactive,deceased,archived'], 'preferred_name' => ['sometimes', 'nullable', 'string', 'max:160']]);
        DB::transaction(function () use ($patient, $data, $request): void {
            $previous = $patient->status;
            $patient->fill(array_intersect_key($data, array_flip(['preferred_language', 'status'])))->save();
            if (isset($data['status']) && $data['status'] !== $previous) DB::table('patient_status_history')->insert(['patient_id' => $patient->id, 'previous_status' => $previous, 'new_status' => $data['status'], 'reason' => $request->string('reason')->toString() ?: 'Patient status updated', 'changed_by' => optional($request->user())->getAuthIdentifier(), 'created_at' => now()]);
            if (array_key_exists('preferred_name', $data)) DB::table('patient_names')->where('patient_id', $patient->id)->where('is_current', true)->update(['preferred_name' => $data['preferred_name']]);
        });
        return response()->json(['success' => true, 'message' => 'Patient updated', 'data' => $patient->fresh(), 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(fn (Builder $q) => $q->where('canonical_mrn', 'ilike', '%'.$search.'%')->orWhere('id', $search)->orWhereExists(fn ($names) => $names->select(DB::raw(1))->from('patient_names')->whereColumn('patient_names.patient_id', 'patients.id')->where('is_current', true)->where(fn ($name) => $name->where('english_full_name', 'ilike', '%'.$search.'%')->orWhere('myanmar_full_name', 'ilike', '%'.$search.'%'))));
        }
    }

    private function pagination(Request $request, $paginator): array
    {
        return ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $paginator->currentPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total(), 'last_page' => $paginator->lastPage()]];
    }

    private function contextRequired(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Authorized tenant context is required', 'code' => 'TENANT_CONTEXT_REQUIRED', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 403); }
    private function notFound(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Patient not found', 'code' => 'NOT_FOUND', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 404); }
}
