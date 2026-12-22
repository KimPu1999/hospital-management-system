<?php
namespace App\Http\Controllers\Api;

use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Phase 12 IPD read boundary. All results come from tenant-scoped PostgreSQL tables. */
class InpatientController
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $tenantId = $this->tenantContext->id($request);
        if ($tenantId === null) return $this->contextRequired($request);

        $resource = strtolower(trim($resource));
        if ($resource === 'ipd/dashboard') {
            return $this->dashboard($request, $tenantId);
        }

        $query = $this->queryFor($resource, $request, $tenantId);
        if ($query === null) {
            return response()->json([
                'success' => true,
                'message' => ucfirst(str_replace('-', ' ', $resource)).' retrieved',
                'data' => [],
                'meta' => ['request_id' => $request->header('X-Request-ID'), 'connected' => false, 'pagination' => $this->pagination($request, 0)],
            ]);
        }

        $perPage = min(max($request->integer('per_page', 25), 1), 100);
        $rows = $query->paginate($perPage);
        return response()->json([
            'success' => true,
            'message' => ucfirst(str_replace('-', ' ', $resource)).' retrieved',
            'data' => $rows->items(),
            'meta' => ['request_id' => $request->header('X-Request-ID'), 'connected' => true, 'pagination' => $this->pagination($request, $rows->total(), $rows->currentPage(), $rows->perPage(), $rows->lastPage())],
        ]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires the configured inpatient service, patient authorization, and transactional workflow.",'code'=>'IPD_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available.",'code'=>'NOT_FOUND','request_id'=>$request->header('X-Request-ID')],404);
    }

    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        $clinical = str_contains($resource,'discharge') || str_contains($resource,'medication') || str_contains($resource,'clinical') || str_contains($resource,'encounter');
        return response()->json(['success'=>false,'message'=>$clinical?'Inpatient clinical authorization and signing services are unavailable; no admission, allocation, medication, discharge, or clinical decision is presented.':"{$resource} {$action} requires the configured inpatient service and applicable authorization.",'code'=>$clinical?'IPD_CLINICAL_SERVICE_UNAVAILABLE':'IPD_WORKFLOW_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    private function queryFor(string $resource, Request $request, string $tenantId): mixed
    {
        $hospitalId = $request->attributes->get('hospital_id');
        $branchId = $request->attributes->get('branch_id');
        $query = null;

        switch ($resource) {
            case 'ipd/admission-requests':
                $query = DB::table('admission_requests as a')->leftJoin('inpatient_departments as d', 'd.id', '=', 'a.requested_department_id')->leftJoin('hospitals as h', 'h.id', '=', 'a.requested_hospital_id')->where('a.tenant_id', $tenantId)->select(['a.id', 'a.patient_id', 'a.requested_hospital_id as hospital_id', 'h.name as hospital_name', 'a.requested_department_id as department_id', 'd.name as department_name', 'a.priority', 'a.status', 'a.requested_at', 'a.requested_for', 'a.required_level_of_care', 'a.created_at']);
                if ($hospitalId) $query->where('a.requested_hospital_id', $hospitalId);
                break;
            case 'ipd/admissions':
                $query = DB::table('inpatient_encounters as e')->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->where('e.tenant_id', $tenantId)->select(['e.id', 'e.admission_number', 'e.patient_id', 'e.hospital_id', 'h.name as hospital_name', 'e.branch_id', 'e.department_id', 'e.status', 'e.admitted_at', 'e.current_bed_id', 'e.created_at']);
                if ($hospitalId) $query->where('e.hospital_id', $hospitalId);
                if ($branchId) $query->where('e.branch_id', $branchId);
                break;
            case 'ipd/wards':
                $query = DB::table('inpatient_wards as w')->leftJoin('hospitals as h', 'h.id', '=', 'w.hospital_id')->where('w.tenant_id', $tenantId)->select(['w.id', 'w.code', 'w.name', 'w.english_name', 'w.myanmar_name', 'w.hospital_id', 'h.name as hospital_name', 'w.branch_id', 'w.ward_type', 'w.status']);
                if ($hospitalId) $query->where('w.hospital_id', $hospitalId);
                if ($branchId) $query->where('w.branch_id', $branchId);
                break;
            case 'ipd/rooms':
                $query = DB::table('inpatient_rooms as r')->join('inpatient_wards as w', 'w.id', '=', 'r.ward_id')->where('r.tenant_id', $tenantId)->select(['r.id', 'r.room_number', 'r.name', 'r.ward_id', 'w.code as ward_code', 'w.name as ward_name', 'r.configured_capacity', 'r.status', 'r.maintenance_status']);
                if ($hospitalId) $query->where('w.hospital_id', $hospitalId);
                if ($branchId) $query->where('w.branch_id', $branchId);
                break;
            case 'ipd/beds':
            case 'ipd/bed-availability':
            case 'ipd/bed-reservations':
            case 'ipd/bed-allocations':
            case 'ipd/bed-board':
                $query = DB::table('inpatient_beds as b')->join('inpatient_wards as w', 'w.id', '=', 'b.ward_id')->join('inpatient_rooms as r', 'r.id', '=', 'b.room_id')->leftJoin('bed_allocations as ba', function ($join): void { $join->on('ba.bed_id', '=', 'b.id')->where('ba.status', 'active')->whereNull('ba.ends_at'); })->where('b.tenant_id', $tenantId)->select(['b.id', 'b.code', 'b.bed_number', 'b.ward_id', 'w.code as ward_code', 'w.name as ward_name', 'b.room_id', 'r.room_number', 'b.operational_status', 'b.readiness_status', 'b.maintenance_status', DB::raw('CASE WHEN ba.id IS NULL THEN false ELSE true END as occupied')]);
                if ($hospitalId) $query->where('w.hospital_id', $hospitalId);
                if ($branchId) $query->where('w.branch_id', $branchId);
                break;
            case 'ipd/census':
                $query = DB::table('inpatient_encounters as e')->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->leftJoin('inpatient_beds as b', 'b.id', '=', 'e.current_bed_id')->where('e.tenant_id', $tenantId)->whereNotIn('e.status', ['cancelled', 'discharged'])->select(['e.id', 'e.admission_number', 'e.patient_id', 'e.hospital_id', 'h.name as hospital_name', 'e.status', 'e.admitted_at', 'e.current_bed_id', 'b.code as bed_code']);
                if ($hospitalId) $query->where('e.hospital_id', $hospitalId);
                if ($branchId) $query->where('e.branch_id', $branchId);
                break;
            case 'ipd/housekeeping':
            case 'ipd/bed-turnover':
            case 'ipd/maintenance':
                $query = DB::table('housekeeping_tasks as t')->leftJoin('inpatient_beds as b', 'b.id', '=', 't.bed_id')->leftJoin('inpatient_rooms as r', 'r.id', '=', 't.room_id')->leftJoin('inpatient_wards as w', 'w.id', '=', 'b.ward_id')->where('t.tenant_id', $tenantId)->select(['t.id', 't.task_type', 't.status', 't.bed_id', 'b.code as bed_code', 't.room_id', 'r.room_number', 'w.name as ward_name', 't.started_at', 't.completed_at']);
                if ($hospitalId) $query->where('w.hospital_id', $hospitalId);
                if ($branchId) $query->where('w.branch_id', $branchId);
                break;
        }

        if ($query && $request->filled('status')) {
            $statusColumn = $resource === 'ipd/admission-requests' ? 'a.status' : ($resource === 'ipd/housekeeping' || $resource === 'ipd/bed-turnover' || $resource === 'ipd/maintenance' ? 't.status' : ($resource === 'ipd/beds' || $resource === 'ipd/bed-availability' || $resource === 'ipd/bed-reservations' || $resource === 'ipd/bed-allocations' || $resource === 'ipd/bed-board' ? 'b.operational_status' : 'e.status'));
            $query->where($statusColumn, $request->string('status')->toString());
        }
        if ($query) {
            $orderColumn = 'e.created_at';
            if (in_array($resource, ['ipd/housekeeping', 'ipd/bed-turnover', 'ipd/maintenance'], true)) $orderColumn = 't.id';
            elseif ($resource === 'ipd/admission-requests') $orderColumn = 'a.created_at';
            elseif ($resource === 'ipd/wards') $orderColumn = 'w.id';
            elseif ($resource === 'ipd/rooms') $orderColumn = 'r.id';
            elseif (in_array($resource, ['ipd/beds', 'ipd/bed-availability', 'ipd/bed-reservations', 'ipd/bed-allocations', 'ipd/bed-board'], true)) $orderColumn = 'b.id';
            $query->orderByDesc($orderColumn);
        }
        return $query;
    }

    private function dashboard(Request $request, string $tenantId): JsonResponse
    {
        $hospitalId = $request->attributes->get('hospital_id');
        $branchId = $request->attributes->get('branch_id');
        $admissions = DB::table('inpatient_encounters as e')->where('e.tenant_id', $tenantId)->whereNotIn('e.status', ['cancelled', 'discharged']);
        $beds = DB::table('inpatient_beds as b')->join('inpatient_wards as w', 'w.id', '=', 'b.ward_id')->where('b.tenant_id', $tenantId);
        $occupiedBeds = DB::table('bed_allocations as a')->join('inpatient_beds as b', 'b.id', '=', 'a.bed_id')->join('inpatient_wards as w', 'w.id', '=', 'b.ward_id')->where('a.tenant_id', $tenantId)->where('a.status', 'active')->whereNull('a.ends_at');
        $requests = DB::table('admission_requests as a')->where('a.tenant_id', $tenantId)->whereIn('a.status', ['requested', 'submitted', 'under_review', 'approved']);
        $housekeeping = DB::table('housekeeping_tasks as t')->where('t.tenant_id', $tenantId)->whereNotIn('t.status', ['completed', 'cancelled']);
        if ($hospitalId) { $admissions->where('e.hospital_id', $hospitalId); $beds->where('w.hospital_id', $hospitalId); $occupiedBeds->where('w.hospital_id', $hospitalId); $requests->where('a.requested_hospital_id', $hospitalId); $housekeeping->whereExists(fn ($q) => $q->select(DB::raw(1))->from('inpatient_beds as hb')->join('inpatient_wards as hw', 'hw.id', '=', 'hb.ward_id')->whereColumn('hb.id', 't.bed_id')->where('hw.hospital_id', $hospitalId)); }
        if ($branchId) { $admissions->where('e.branch_id', $branchId); $beds->where('w.branch_id', $branchId); $occupiedBeds->where('w.branch_id', $branchId); $housekeeping->whereExists(fn ($q) => $q->select(DB::raw(1))->from('inpatient_beds as hb')->join('inpatient_wards as hw', 'hw.id', '=', 'hb.ward_id')->whereColumn('hb.id', 't.bed_id')->where('hw.branch_id', $branchId)); }
        $totalBeds = (clone $beds)->count('b.id');
        $occupied = (clone $occupiedBeds)->count('a.id');
        $admissionRows = (clone $admissions)->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->orderByDesc('e.admitted_at')->limit(25)->get(['e.id', 'e.admission_number', 'e.patient_id', 'e.hospital_id', 'h.name as hospital_name', 'e.status', 'e.admitted_at', 'e.current_bed_id']);
        $bedRows = (clone $beds)->leftJoin('bed_allocations as a', function ($join): void { $join->on('a.bed_id', '=', 'b.id')->where('a.status', 'active')->whereNull('a.ends_at'); })->leftJoin('inpatient_rooms as r', 'r.id', '=', 'b.room_id')->orderBy('w.name')->orderBy('r.room_number')->orderBy('b.code')->limit(100)->get(['b.id', 'b.code', 'b.operational_status', 'b.readiness_status', 'w.name as ward_name', 'r.room_number', DB::raw('CASE WHEN a.id IS NULL THEN false ELSE true END as occupied')]);
        return response()->json(['success' => true, 'message' => 'IPD dashboard retrieved from PostgreSQL', 'data' => ['metrics' => ['active_admissions' => (clone $admissions)->count(), 'total_beds' => $totalBeds, 'occupied_beds' => $occupied, 'available_beds' => max($totalBeds - $occupied, 0), 'pending_admission_requests' => (clone $requests)->count(), 'open_housekeeping_tasks' => (clone $housekeeping)->count()], 'admissions' => $admissionRows, 'beds' => $bedRows], 'meta' => ['request_id' => $request->header('X-Request-ID'), 'connected' => true, 'scope' => ['tenant_id' => $tenantId, 'hospital_id' => $hospitalId, 'branch_id' => $branchId]]]);
    }

    private function pagination(Request $request, int $total, int $page = 1, int $perPage = 25, int $lastPage = 1): array
    {
        return ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'last_page' => $lastPage];
    }

    private function contextRequired(Request $request): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Authorized tenant context is required', 'code' => 'TENANT_CONTEXT_REQUIRED', 'meta' => ['request_id' => $request->header('X-Request-ID')]], 403);
    }
}
