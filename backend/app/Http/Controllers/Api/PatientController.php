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
        $query = Patient::query()->where('tenant_id', $tenantId);
        $this->applyFilters($query, $request);
        $patients = $query->orderByDesc('created_at')->paginate($perPage);
        return response()->json(['success' => true, 'message' => 'Patients retrieved', 'data' => $patients->items(), 'meta' => $this->pagination($request, $patients)]);
    }

    public function search(Request $request): JsonResponse { return $this->index($request); }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $validated = $request->validate(['preferred_language' => ['sometimes', 'string', 'max:10'], 'status' => ['sometimes', 'in:active,inactive,archived']]);
        $patient = DB::transaction(function () use ($tenantId, $validated): Patient {
            $patient = new Patient($validated + ['tenant_id' => $tenantId, 'canonical_mrn' => 'MRN-'.strtoupper(Str::random(12))]);
            $patient->save();
            return $patient;
        });
        return response()->json(['success' => true, 'message' => 'Patient registered', 'data' => $patient, 'meta' => ['request_id' => $request->header('X-Request-ID')]], 201);
    }

    public function temporaryRegistration(Request $request): JsonResponse { return $this->store($request); }

    public function show(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $patient = Patient::query()->where('tenant_id', $tenantId)->with(['appointments', 'encounters'])->find($id);
        if ($patient === null) return $this->notFound($request);
        return response()->json(['success' => true, 'message' => 'Patient retrieved', 'data' => $patient, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);
        $patient = Patient::query()->where('tenant_id', $tenantId)->find($id);
        if ($patient === null) return $this->notFound($request);
        $patient->fill($request->validate(['preferred_language' => ['sometimes', 'string', 'max:10'], 'status' => ['sometimes', 'in:active,inactive,archived']]))->save();
        return response()->json(['success' => true, 'message' => 'Patient updated', 'data' => $patient->fresh(), 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(fn (Builder $q) => $q->where('canonical_mrn', 'ilike', '%'.$search.'%')->orWhere('id', $search));
        }
    }

    private function pagination(Request $request, $paginator): array
    {
        return ['request_id' => $request->header('X-Request-ID'), 'pagination' => ['page' => $paginator->currentPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total(), 'last_page' => $paginator->lastPage()]];
    }

    private function contextRequired(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Authorized tenant context is required', 'code' => 'TENANT_CONTEXT_REQUIRED', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 403); }
    private function notFound(Request $request): JsonResponse { return response()->json(['success' => false, 'message' => 'Patient not found', 'code' => 'NOT_FOUND', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 404); }
}
