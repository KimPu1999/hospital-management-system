<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Patient-facing directory read model.
 *
 * Canonical hospitals, branches, departments, specialties, and services remain
 * the source of truth. Only records with an explicit published projection are
 * returned; this controller never turns directory IDs into clinical access.
 */
final class PatientDirectoryController
{
    public function hospitals(Request $request): JsonResponse
    {
        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'specialty_id' => ['nullable', 'uuid'],
            'service_id' => ['nullable', 'uuid'],
            'emergency' => ['nullable', 'in:available,unavailable,unknown'],
            'sort' => ['nullable', 'in:name,updated'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $query = $this->hospitalQuery($request);
        $term = trim((string) ($data['query'] ?? ''));
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($builder) use ($like): void {
                $builder->where('h.name', 'ilike', $like)
                    ->orWhere('h.code', 'ilike', $like)
                    ->orWhereRaw("COALESCE(dp.payload->>'city', '') ILIKE ?", [$like])
                    ->orWhereRaw("COALESCE(dp.payload->>'locality', '') ILIKE ?", [$like])
                    ->orWhereRaw("COALESCE(dp.payload->>'name_my', '') ILIKE ?", [$like]);
            });
        }
        if (! empty($data['city'])) $query->whereRaw("COALESCE(dp.payload->>'city', '') ILIKE ?", ['%'.$data['city'].'%']);
        if (! empty($data['emergency'])) $query->whereRaw("COALESCE(dp.payload->>'emergency_status', 'unknown') = ?", [$data['emergency']]);
        if (! empty($data['specialty_id'])) $this->whereHospitalHasSpecialty($query, $data['specialty_id']);
        if (! empty($data['service_id'])) $this->whereHospitalHasService($query, $data['service_id']);

        $sort = $data['sort'] ?? 'name';
        $rows = $query->orderBy($sort === 'updated' ? 'dp.updated_at' : 'h.name')->orderBy('h.id')->paginate($data['per_page'] ?? 20);
        return $this->ok($request, [
            'hospitals' => collect($rows->items())->map(fn (object $row): array => $this->hospitalResource($row))->values(),
            'pagination' => $this->pagination($rows),
            'filters' => ['query' => $term, 'city' => $data['city'] ?? null, 'specialty_id' => $data['specialty_id'] ?? null, 'service_id' => $data['service_id'] ?? null, 'emergency' => $data['emergency'] ?? null],
        ]);
    }

    public function doctors(Request $request): JsonResponse
    {
        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:120'],
            'hospital_id' => ['nullable', 'uuid'],
            'branch_id' => ['nullable', 'uuid'],
            'specialty_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $query = $this->doctorQuery($request);
        if (! empty($data['query'])) {
            $like = '%'.trim($data['query']).'%';
            $query->where(fn ($builder) => $builder->where('p.english_full_name', 'ilike', $like)->orWhere('p.myanmar_full_name', 'ilike', $like)->orWhere('p.doctor_code', 'ilike', $like));
        }
        if (! empty($data['hospital_id'])) $query->where('p.primary_hospital_id', $data['hospital_id']);
        if (! empty($data['branch_id'])) $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('practitioner_schedules as ps')->whereColumn('ps.practitioner_id', 'p.id')->where('ps.branch_id', $data['branch_id'])->where('ps.status', 'active'));
        if (! empty($data['specialty_id'])) $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('practitioner_specialties as ps')->whereColumn('ps.practitioner_id', 'p.id')->where('ps.specialty_id', $data['specialty_id'])->where('ps.verification_status', 'verified'));
        $rows = $query->orderBy('p.english_full_name')->orderBy('p.id')->paginate($data['per_page'] ?? 20);
        return $this->ok($request, ['doctors' => collect($rows->items())->map(fn (object $row): array => $this->doctorResource($row))->values(), 'pagination' => $this->pagination($rows), 'filters' => $data]);
    }

    public function showDoctor(Request $request, string $doctorId): JsonResponse
    {
        $row = $this->doctorQuery($request)->where('p.id', $doctorId)->first();
        if (! $row) return $this->error($request, 'Published doctor directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        return $this->ok($request, ['doctor' => $this->doctorResource($row, true)]);
    }

    public function showHospital(Request $request, string $hospitalId): JsonResponse
    {
        $row = $this->hospitalQuery($request)->where('h.id', $hospitalId)->first();
        if (! $row) return $this->error($request, 'Published hospital directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        $hospital = $this->hospitalResource($row);
        $hospital['branches'] = $this->branchRows($hospitalId);
        $hospital['departments'] = $this->departmentRows($hospitalId);
        $hospital['services'] = $this->serviceRows($hospitalId);
        return $this->ok($request, ['hospital' => $hospital]);
    }

    public function branches(Request $request, string $hospitalId): JsonResponse
    {
        if (! $this->publishedHospital($request, $hospitalId)) return $this->error($request, 'Published hospital directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        return $this->ok($request, ['branches' => $this->branchRows($hospitalId)]);
    }

    public function showBranch(Request $request, string $branchId): JsonResponse
    {
        $row = $this->branchQuery()->where('b.id', $branchId)->first();
        if (! $row) return $this->error($request, 'Published branch directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        $branch = $this->branchResource($row);
        $branch['departments'] = $this->departmentRows((string) $row->hospital_id, $branchId);
        $branch['services'] = $this->serviceRows((string) $row->hospital_id, $branchId);
        return $this->ok($request, ['branch' => $branch]);
    }

    public function departments(Request $request, string $hospitalId): JsonResponse
    {
        if (! $this->publishedHospital($request, $hospitalId)) return $this->error($request, 'Published hospital directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        return $this->ok($request, ['departments' => $this->departmentRows($hospitalId, $request->query('branch_id'))]);
    }

    public function showDepartment(Request $request, string $departmentId): JsonResponse
    {
        $row = $this->departmentQuery()->where('d.id', $departmentId)->first();
        if (! $row) return $this->error($request, 'Published department directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        $department = $this->departmentResource($row);
        $department['services'] = $this->serviceRows((string) $row->hospital_id, $row->branch_id, $departmentId);
        return $this->ok($request, ['department' => $department]);
    }

    public function specialties(Request $request): JsonResponse
    {
        $rows = DB::table('medical_specialties as s')
            ->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 's.id')->where('dp.entity_type', 'specialty')->where('dp.status', 'published'); })
            ->leftJoin('tenants as t', 't.id', '=', 's.tenant_id')->where('t.is_active', true)
            ->where('s.status', 'active')->orderBy('s.english_name')->orderBy('s.id')
            ->get(['s.id', 's.code', 's.english_name', 's.myanmar_name', 's.category', 'dp.payload']);
        return $this->ok($request, ['specialties' => $rows->map(fn (object $row): array => ['id' => (string) $row->id, 'code' => $row->code, 'name' => $row->english_name, 'name_my' => $row->myanmar_name, 'category' => $row->category, 'publication' => $this->safePayload($row->payload)])->values()]);
    }

    public function services(Request $request): JsonResponse
    {
        $rows = $this->serviceQuery()->orderBy('hs.name')->orderBy('hs.id')->get();
        return $this->ok($request, ['services' => $rows->map(fn (object $row): array => $this->serviceResource($row))->values()]);
    }

    public function contacts(Request $request, string $hospitalId): JsonResponse
    {
        $row = $this->hospitalQuery($request)->where('h.id', $hospitalId)->first();
        if (! $row) return $this->error($request, 'Published hospital directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        return $this->ok($request, ['hospital_id' => $hospitalId, 'contacts' => $this->hospitalResource($row)['contacts']]);
    }

    public function schedules(Request $request, string $hospitalId): JsonResponse
    {
        $row = $this->hospitalQuery($request)->where('h.id', $hospitalId)->first();
        if (! $row) return $this->error($request, 'Published hospital directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        return $this->ok($request, ['hospital_id' => $hospitalId, 'schedule' => $this->hospitalResource($row)['schedule']]);
    }

    public function emergency(Request $request, string $hospitalId): JsonResponse
    {
        $row = $this->hospitalQuery($request)->where('h.id', $hospitalId)->first();
        if (! $row) return $this->error($request, 'Published hospital directory entry was not found.', 'DIRECTORY_NOT_FOUND', 404);
        return $this->ok($request, ['hospital_id' => $hospitalId, 'emergency' => $this->hospitalResource($row)['emergency']]);
    }

    public function favorites(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'A verified patient portal account is required for favorites.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $rows = $this->hospitalQuery($request)->join('patient_hospital_favorites as f', function ($join) use ($account): void { $join->on('f.hospital_id', '=', 'h.id')->where('f.portal_account_id', $account->id); })->orderByDesc('f.updated_at')->get();
        return $this->ok($request, ['hospitals' => $rows->map(fn (object $row): array => $this->hospitalResource($row) + ['favorite' => true])->values()]);
    }

    public function setFavorite(Request $request, string $hospitalId): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'A verified patient portal account is required for favorites.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        if (! $this->publishedHospital($request, $hospitalId)) return $this->error($request, 'Only published hospitals can be favorited.', 'DIRECTORY_NOT_FOUND', 404);
        DB::table('patient_hospital_favorites')->updateOrInsert(['portal_account_id' => $account->id, 'hospital_id' => $hospitalId], ['tenant_id' => $account->tenant_id, 'updated_at' => now(), 'created_at' => now()]);
        return $this->ok($request, ['hospital_id' => $hospitalId, 'favorite' => true]);
    }

    public function removeFavorite(Request $request, string $hospitalId): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'A verified patient portal account is required for favorites.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $deleted = DB::table('patient_hospital_favorites')->where('portal_account_id', $account->id)->where('hospital_id', $hospitalId)->delete();
        return $this->ok($request, ['hospital_id' => $hospitalId, 'favorite' => false, 'deleted' => $deleted > 0]);
    }

    public function recent(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'A verified patient portal account is required for recent hospitals.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $rows = $this->hospitalQuery($request)->join('patient_hospital_recent_views as r', function ($join) use ($account): void { $join->on('r.hospital_id', '=', 'h.id')->where('r.portal_account_id', $account->id); })->orderByDesc('r.viewed_at')->limit(20)->get();
        return $this->ok($request, ['hospitals' => $rows->map(fn (object $row): array => $this->hospitalResource($row) + ['viewed_at' => $row->viewed_at])->values()]);
    }

    public function addRecent(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'A verified patient portal account is required for recent hospitals.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['hospital_id' => ['required', 'uuid']]);
        if (! $this->publishedHospital($request, $data['hospital_id'])) return $this->error($request, 'Only published hospitals can be added to recent history.', 'DIRECTORY_NOT_FOUND', 404);
        DB::table('patient_hospital_recent_views')->updateOrInsert(['portal_account_id' => $account->id, 'hospital_id' => $data['hospital_id']], ['tenant_id' => $account->tenant_id, 'viewed_at' => now()]);
        return $this->ok($request, ['hospital_id' => $data['hospital_id'], 'recorded' => true]);
    }

    public function clearRecent(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'A verified patient portal account is required for recent hospitals.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $deleted = DB::table('patient_hospital_recent_views')->where('portal_account_id', $account->id)->delete();
        return $this->ok($request, ['deleted' => $deleted]);
    }

    private function hospitalQuery(Request $request)
    {
        return DB::table('hospitals as h')->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'h.id')->where('dp.entity_type', 'hospital')->where('dp.status', 'published'); })->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'h.tenant_id')->where('t.is_active', true); })->leftJoin('organizations as o', 'o.id', '=', 'h.organization_id')->select(['h.id', 'h.tenant_id', 'h.name', 'h.code', 'h.organization_id', 'o.name as organization_name', 'dp.payload', 'dp.verified_at', 'dp.published_at', 'dp.updated_at']);
    }

    private function doctorQuery(Request $request)
    {
        return DB::table('practitioners as p')
            ->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'p.id')->where('dp.entity_type', 'doctor')->where('dp.status', 'published'); })
            ->join('hospitals as h', 'h.id', '=', 'p.primary_hospital_id')
            ->join('directory_publications as hp', function ($join): void { $join->on('hp.entity_id', '=', 'h.id')->where('hp.entity_type', 'hospital')->where('hp.status', 'published'); })
            ->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'p.tenant_id')->where('t.is_active', true); })
            ->leftJoin('departments as d', 'd.id', '=', 'p.primary_department_id')
            ->where('p.status', 'active')
            ->select(['p.id', 'p.tenant_id', 'p.doctor_code', 'p.professional_title', 'p.english_full_name', 'p.myanmar_full_name', 'p.biography', 'p.primary_hospital_id', 'p.primary_department_id', 'h.name as hospital_name', 'd.name as department_name', 'dp.payload', 'dp.verified_at', 'dp.published_at']);
    }

    private function branchQuery()
    {
        return DB::table('branches as b')->join('hospitals as h', 'h.id', '=', 'b.hospital_id')->join('directory_publications as hdp', function ($join): void { $join->on('hdp.entity_id', '=', 'h.id')->where('hdp.entity_type', 'hospital')->where('hdp.status', 'published'); })->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'b.id')->where('dp.entity_type', 'branch')->where('dp.status', 'published'); })->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'b.tenant_id')->where('t.is_active', true); })->select(['b.id', 'b.tenant_id', 'b.hospital_id', 'b.name', 'b.code', 'dp.payload', 'dp.verified_at', 'dp.published_at', 'dp.updated_at']);
    }

    private function departmentQuery()
    {
        return DB::table('departments as d')->join('hospitals as h', 'h.id', '=', 'd.hospital_id')->join('directory_publications as hdp', function ($join): void { $join->on('hdp.entity_id', '=', 'h.id')->where('hdp.entity_type', 'hospital')->where('hdp.status', 'published'); })->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'd.id')->where('dp.entity_type', 'department')->where('dp.status', 'published'); })->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'd.tenant_id')->where('t.is_active', true); })->select(['d.id', 'd.tenant_id', 'd.hospital_id', 'd.branch_id', 'd.code', 'd.name', 'd.localized_name', 'dp.payload', 'dp.verified_at', 'dp.published_at', 'dp.updated_at']);
    }

    private function serviceQuery()
    {
        return DB::table('hospital_services as hs')->join('hospitals as h', 'h.id', '=', 'hs.hospital_id')->join('directory_publications as hdp', function ($join): void { $join->on('hdp.entity_id', '=', 'h.id')->where('hdp.entity_type', 'hospital')->where('hdp.status', 'published'); })->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'hs.id')->where('dp.entity_type', 'service')->where('dp.status', 'published'); })->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'hs.tenant_id')->where('t.is_active', true); })->leftJoin('service_categories as sc', 'sc.id', '=', 'hs.category_id')->leftJoin('medical_specialties as ms', 'ms.id', '=', 'hs.specialty_id')->where('hs.public_visibility', true)->where('hs.availability_status', 'active')->select(['hs.id', 'hs.tenant_id', 'hs.hospital_id', 'hs.branch_id', 'hs.department_id', 'hs.code', 'hs.name', 'hs.localized_name', 'hs.description', 'hs.estimated_duration_minutes', 'hs.appointment_required', 'sc.name as category_name', 'ms.english_name as specialty_name', 'dp.payload', 'dp.verified_at', 'dp.published_at']);
    }

    private function branchRows(string $hospitalId): array
    {
        return $this->branchQuery()->where('b.hospital_id', $hospitalId)->orderBy('b.name')->orderBy('b.id')->get()->map(fn (object $row): array => $this->branchResource($row))->values()->all();
    }

    private function departmentRows(string $hospitalId, ?string $branchId = null): array
    {
        return $this->departmentQuery()->where('d.hospital_id', $hospitalId)->when($branchId, fn ($query) => $query->where('d.branch_id', $branchId))->orderBy('d.name')->orderBy('d.id')->get()->map(fn (object $row): array => $this->departmentResource($row))->values()->all();
    }

    private function serviceRows(string $hospitalId, ?string $branchId = null, ?string $departmentId = null): array
    {
        return $this->serviceQuery()->where('hs.hospital_id', $hospitalId)->when($branchId, fn ($query) => $query->where('hs.branch_id', $branchId))->when($departmentId, fn ($query) => $query->where('hs.department_id', $departmentId))->orderBy('hs.name')->orderBy('hs.id')->get()->map(fn (object $row): array => $this->serviceResource($row))->values()->all();
    }

    private function whereHospitalHasSpecialty($query, string $specialtyId): void
    {
        $query->whereExists(function ($subquery) use ($specialtyId): void {
            $subquery->select(DB::raw(1))->from('hospital_services as hs')->whereColumn('hs.hospital_id', 'h.id')->where('hs.specialty_id', $specialtyId)->where('hs.public_visibility', true)->where('hs.availability_status', 'active')->whereExists(function ($publication) {
                $publication->select(DB::raw(1))->from('directory_publications as sdp')->whereColumn('sdp.entity_id', 'hs.id')->where('sdp.entity_type', 'service')->where('sdp.status', 'published');
            });
        });
    }

    private function whereHospitalHasService($query, string $serviceId): void
    {
        $query->whereExists(function ($subquery) use ($serviceId): void { $subquery->select(DB::raw(1))->from('hospital_services as hs')->whereColumn('hs.hospital_id', 'h.id')->where('hs.id', $serviceId)->where('hs.public_visibility', true)->where('hs.availability_status', 'active')->whereExists(function ($publication) { $publication->select(DB::raw(1))->from('directory_publications as sdp')->whereColumn('sdp.entity_id', 'hs.id')->where('sdp.entity_type', 'service')->where('sdp.status', 'published'); }); });
    }

    private function publishedHospital(Request $request, string $hospitalId): bool
    {
        return $this->hospitalQuery($request)->where('h.id', $hospitalId)->exists();
    }

    private function hospitalResource(object $row): array
    {
        $payload = $this->safePayload($row->payload ?? null);
        return ['id' => (string) $row->id, 'name' => $row->name, 'name_my' => $payload['name_my'] ?? null, 'code' => $row->code, 'type' => $payload['hospital_type'] ?? null, 'organization' => $row->organization_name, 'description' => $payload['description'] ?? null, 'locality' => $payload['locality'] ?? null, 'city' => $payload['city'] ?? null, 'address' => $this->address($payload['address'] ?? null), 'branding' => ['logo_url' => $this->safeUrl($payload['logo_url'] ?? null), 'cover_url' => $this->safeUrl($payload['cover_url'] ?? null)], 'contacts' => $this->contactsData($payload['contacts'] ?? []), 'schedule' => $this->scheduleData($payload['schedule'] ?? null), 'emergency' => $this->emergencyData($payload), 'verified_at' => $row->verified_at, 'published_at' => $row->published_at, 'favorite' => false];
    }

    private function doctorResource(object $row, bool $detail = false): array
    {
        $payload = $this->safePayload($row->payload ?? null);
        $specialties = DB::table('practitioner_specialties as ps')->join('medical_specialties as s', 's.id', '=', 'ps.specialty_id')->where('ps.practitioner_id', $row->id)->where('ps.verification_status', 'verified')->orderByDesc('ps.is_primary')->orderBy('s.english_name')->get(['s.id', 's.english_name', 's.myanmar_name'])->map(fn (object $specialty): array => ['id' => (string) $specialty->id, 'name' => $specialty->english_name, 'name_my' => $specialty->myanmar_name])->values()->all();
        $resource = ['id' => (string) $row->id, 'doctor_code' => $row->doctor_code, 'title' => $row->professional_title, 'name' => $row->english_full_name ?: $row->myanmar_full_name, 'name_my' => $row->myanmar_full_name, 'biography' => $row->biography, 'hospital' => ['id' => (string) $row->primary_hospital_id, 'name' => $row->hospital_name], 'department' => $row->department_name, 'specialties' => $specialties, 'consultation_types' => $payload['consultation_types'] ?? [], 'fee' => $payload['fee'] ?? null, 'availability' => 'schedule_not_published', 'verified_at' => $row->verified_at, 'published_at' => $row->published_at];
        if ($detail) $resource['schedule'] = [];
        return $resource;
    }

    private function branchResource(object $row): array
    {
        $payload = $this->safePayload($row->payload ?? null);
        return ['id' => (string) $row->id, 'hospital_id' => (string) $row->hospital_id, 'name' => $row->name, 'name_my' => $payload['name_my'] ?? null, 'code' => $row->code, 'locality' => $payload['locality'] ?? null, 'city' => $payload['city'] ?? null, 'address' => $this->address($payload['address'] ?? null), 'contacts' => $this->contactsData($payload['contacts'] ?? []), 'schedule' => $this->scheduleData($payload['schedule'] ?? null), 'emergency' => $this->emergencyData($payload), 'verified_at' => $row->verified_at, 'published_at' => $row->published_at];
    }

    private function departmentResource(object $row): array
    {
        $payload = $this->safePayload($row->payload ?? null);
        return ['id' => (string) $row->id, 'hospital_id' => (string) $row->hospital_id, 'branch_id' => $row->branch_id ? (string) $row->branch_id : null, 'code' => $row->code, 'name' => $row->name, 'name_my' => $payload['name_my'] ?? $row->localized_name, 'description' => $payload['description'] ?? null, 'location' => $payload['location'] ?? null, 'contacts' => $this->contactsData($payload['contacts'] ?? []), 'verified_at' => $row->verified_at, 'published_at' => $row->published_at];
    }

    private function serviceResource(object $row): array
    {
        $payload = $this->safePayload($row->payload ?? null);
        return ['id' => (string) $row->id, 'hospital_id' => (string) $row->hospital_id, 'branch_id' => $row->branch_id ? (string) $row->branch_id : null, 'department_id' => $row->department_id ? (string) $row->department_id : null, 'code' => $row->code, 'name' => $row->name, 'name_my' => $payload['name_my'] ?? $row->localized_name, 'description' => $payload['description'] ?? $row->description, 'category' => $row->category_name, 'specialty' => $row->specialty_name, 'estimated_duration_minutes' => $row->estimated_duration_minutes, 'appointment_required' => (bool) $row->appointment_required, 'verified_at' => $row->verified_at, 'published_at' => $row->published_at];
    }

    private function account(Request $request): ?object
    {
        $user = $request->user();
        if (! $user) return null;
        $account = DB::table('patient_portal_accounts')->where('user_id', $user->getAuthIdentifier())->where('status', 'active')->first(['id', 'tenant_id']);
        if (! $account) return null;
        $canonical = DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('verification_status', 'verified')->where('is_active', true)->exists();
        return $canonical ? $account : null;
    }

    private function address(mixed $value): ?array
    {
        if (is_string($value) && trim($value) !== '') return ['text' => trim($value), 'city' => null, 'region' => null, 'latitude' => null, 'longitude' => null];
        if (! is_array($value)) return null;
        $latitude = is_numeric($value['latitude'] ?? null) && (float) $value['latitude'] >= -90 && (float) $value['latitude'] <= 90 ? (float) $value['latitude'] : null;
        $longitude = is_numeric($value['longitude'] ?? null) && (float) $value['longitude'] >= -180 && (float) $value['longitude'] <= 180 ? (float) $value['longitude'] : null;
        return ['text' => $value['text'] ?? $value['line'] ?? null, 'city' => $value['city'] ?? null, 'region' => $value['region'] ?? null, 'latitude' => $latitude, 'longitude' => $longitude];
    }

    private function contactsData(mixed $value): array
    {
        if (! is_array($value)) return [];
        return collect($value)->filter(fn ($item) => is_array($item))->map(fn (array $item): array => ['label' => $item['label'] ?? null, 'phone' => $this->phone($item['phone'] ?? null), 'email' => filter_var($item['email'] ?? null, FILTER_VALIDATE_EMAIL) ? $item['email'] : null, 'website' => $this->safeUrl($item['website'] ?? null)])->filter(fn (array $item): bool => $item['phone'] !== null || $item['email'] !== null || $item['website'] !== null)->values()->all();
    }

    private function scheduleData(mixed $value): array
    {
        if (! is_array($value)) return ['status' => 'not_published', 'timezone' => null, 'hours' => []];
        return ['status' => 'published', 'timezone' => $value['timezone'] ?? 'Asia/Yangon', 'hours' => collect($value['hours'] ?? [])->filter(fn ($item) => is_array($item))->map(fn (array $item): array => ['weekday' => $item['weekday'] ?? null, 'label' => $item['label'] ?? null, 'opens_at' => $item['opens_at'] ?? null, 'closes_at' => $item['closes_at'] ?? null, 'closed' => (bool) ($item['closed'] ?? false)])->values()->all()];
    }

    private function emergencyData(array $payload): array
    {
        $status = in_array($payload['emergency_status'] ?? 'unknown', ['available', 'unavailable', 'unknown'], true) ? $payload['emergency_status'] : 'unknown';
        return ['status' => $status, 'description' => $payload['emergency_description'] ?? null, 'phone' => $this->phone($payload['emergency_phone'] ?? null), 'last_verified_at' => $payload['emergency_last_verified_at'] ?? null];
    }

    private function phone(mixed $value): ?string
    {
        if (! is_string($value)) return null;
        $value = trim($value);
        return preg_match('/^[+0-9][0-9 ()-]{5,30}$/', $value) ? $value : null;
    }

    private function safeUrl(mixed $value): ?string
    {
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) return null;
        return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true) ? $value : null;
    }

    private function safePayload(mixed $value): array
    {
        if (is_array($value)) return $value;
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function pagination($rows): array
    {
        return ['page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'has_more' => $rows->hasMorePages()];
    }

    private function ok(Request $request, array $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    private function error(Request $request, string $message, string $code, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status);
    }
}
