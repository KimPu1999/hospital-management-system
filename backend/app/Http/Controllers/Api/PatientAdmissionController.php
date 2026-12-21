<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Patient-facing IPD boundary. Canonical Phase 12 tables are read-only here;
 * patients can submit only non-urgent, reviewable portal requests.
 */
final class PatientAdmissionController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function overview(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);

        $current = $this->currentQuery($context)->first();
        return $this->ok($request, [
            'availability' => 'available',
            'current_admission' => $current ? $this->admission($context, $current) : null,
            'counts' => [
                'current' => $current ? 1 : 0,
                'history' => $this->historyQuery($context)->count(),
            ],
            'urgent_assistance' => [
                'available_in_portal' => false,
                'message' => 'For urgent symptoms or immediate help, contact the ward or local emergency service directly.',
            ],
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->currentQuery($context)->first();
        return $this->ok($request, ['admission' => $row ? $this->admission($context, $row) : null]);
    }

    public function history(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $rows = $this->historyQuery($context)->orderByDesc('e.admitted_at')->orderByDesc('e.created_at')->paginate($this->perPage($request));
        return $this->paginated($request, $rows->getCollection()->map(fn ($row) => $this->admission($context, $row))->values(), $rows);
    }

    public function details(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->historyQuery($context)->where('e.id', $id)->first();
        if (! $row) return $this->error($request, 'Admission is not available in this verified patient context.', 'NOT_FOUND', 404);
        return $this->ok($request, ['admission' => $this->admission($context, $row)]);
    }

    public function location(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->admissionQuery($context)->where('e.id', $id)->first();
        if (! $row) return $this->error($request, 'Admission location is not available in this verified patient context.', 'NOT_FOUND', 404);
        $allocation = DB::table('bed_allocations as a')
            ->join('inpatient_wards as w', 'w.id', '=', 'a.ward_id')
            ->join('inpatient_rooms as r', 'r.id', '=', 'a.room_id')
            ->join('inpatient_beds as b', 'b.id', '=', 'a.bed_id')
            ->where('a.tenant_id', $context['tenant_id'])->where('a.inpatient_encounter_id', $id)
            ->where('a.status', 'active')->whereNull('a.ends_at')->first([
                'w.id as ward_id','w.name as ward_name','r.id as room_id','r.room_number','b.id as bed_id','b.code as bed_code','a.starts_at',
            ]);
        return $this->ok($request, [
            'admission_id' => $id,
            'location' => $allocation ? ['ward' => ['id' => $allocation->ward_id, 'name' => $allocation->ward_name], 'room' => ['id' => $allocation->room_id, 'number' => $allocation->room_number], 'bed' => ['id' => $allocation->bed_id, 'code' => $allocation->bed_code], 'effective_from' => $allocation->starts_at] : null,
            'available' => (bool) $allocation,
            'message' => $allocation ? 'Current location is sourced from the active canonical bed allocation.' : 'No completed active bed allocation has been released for this admission.',
        ]);
    }

    public function careTeam(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        $rows = DB::table('inpatient_care_team_assignments as c')
            ->leftJoin('practitioners as p', 'p.id', '=', 'c.practitioner_id')
            ->where('c.tenant_id', $context['tenant_id'])->where('c.inpatient_encounter_id', $id)
            ->where('c.starts_at', '<=', now())->where(function ($q): void { $q->whereNull('c.ends_at')->orWhere('c.ends_at', '>', now()); })
            ->whereNotNull('c.role')->get(['c.role','p.id as practitioner_id','p.professional_title','p.english_full_name','p.myanmar_full_name']);
        return $this->ok($request, ['care_team' => $rows->map(fn ($row) => ['role' => $row->role, 'practitioner' => $row->practitioner_id ? ['id' => $row->practitioner_id, 'title' => $row->professional_title, 'name' => $row->english_full_name ?: $row->myanmar_full_name] : null])->values(), 'private_contact_details' => false]);
    }

    public function careSummary(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        $row = $this->releasedClinical($context, $id, ['inpatient_care_summary','inpatient_treatment_summary','care_summary'])->first();
        return $this->ok($request, ['available' => (bool) $row, 'release' => $row ?: null, 'message' => $row ? 'Released inpatient care information is available.' : 'No released inpatient care summary is available.']);
    }

    public function carePlan(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        $plan = DB::table('inpatient_treatment_plans as p')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'p.id')->whereIn('r.resource_type', ['inpatient_treatment_plan','care_plan','treatment_plan'])->where('r.release_status', 'released'); })->where('p.tenant_id', $context['tenant_id'])->where('p.inpatient_encounter_id', $id)->first(['p.id','p.objectives','p.interventions','p.status','p.review_at','r.released_at']);
        return $this->ok($request, ['available' => (bool) $plan, 'care_plan' => $plan]);
    }

    public function medications(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['available' => false, 'medications' => [], 'message' => 'Inpatient medication information is shown only when the canonical medication/eMAR service publishes a patient-authorized release. Staff orders are never presented as administration proof.']);
    }

    public function transfers(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        $rows = DB::table('inpatient_transfer_requests as t')->where('t.tenant_id', $context['tenant_id'])->where('t.inpatient_encounter_id', $id)->orderByDesc('t.completed_at')->orderByDesc('t.id')->get(['t.id','t.status','t.reason','t.completed_at']);
        return $this->ok($request, ['transfers' => $rows, 'location_changes_only_after_completion' => true]);
    }

    public function discharge(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = DB::table('inpatient_discharge_plans as p')->join('inpatient_encounters as e','e.id','=','p.inpatient_encounter_id')->where('p.tenant_id',$context['tenant_id'])->whereIn('e.patient_id',$context['patient_ids'])->where('p.inpatient_encounter_id',$id)->first(['p.id','p.target_date','p.destination','p.status','p.reviewed_at']);
        $summary = DB::table('inpatient_discharge_summaries as s')->join('inpatient_discharges as d','d.id','=','s.discharge_id')->where('d.inpatient_encounter_id',$id)->whereIn('s.status',['final','released'])->whereNotNull('s.released_at')->orderByDesc('s.version')->first(['s.id','s.version','s.released_at']);
        return $this->ok($request, ['plan' => $row, 'released_summary' => $summary, 'clinical_discharge_authority' => false]);
    }

    public function dischargeSummary(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $summary = DB::table('inpatient_discharge_summaries as s')
            ->join('inpatient_discharges as d','d.id','=','s.discharge_id')
            ->join('inpatient_encounters as e','e.id','=','d.inpatient_encounter_id')
            ->where('e.tenant_id',$context['tenant_id'])->whereIn('e.patient_id',$context['patient_ids'])->where('e.id',$id)
            ->whereIn('s.status',['final','released'])->whereNotNull('s.released_at')->orderByDesc('s.version')->first(['s.id','s.version','s.content','s.signed_at','s.released_at']);
        return $this->ok($request, ['available' => (bool) $summary, 'summary' => $summary, 'clinical_discharge_authority' => false]);
    }

    public function dischargeMedications(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['available' => false, 'medications' => [], 'message' => 'Only reconciled discharge medications released by the canonical medication service appear here. Inpatient orders are not copied automatically.']);
    }

    public function dischargeDocument(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $summary = DB::table('inpatient_discharge_summaries as s')->join('inpatient_discharges as d','d.id','=','s.discharge_id')->join('inpatient_encounters as e','e.id','=','d.inpatient_encounter_id')->where('e.tenant_id',$context['tenant_id'])->whereIn('e.patient_id',$context['patient_ids'])->where('e.id',$id)->whereIn('s.status',['final','released'])->whereNotNull('s.released_at')->exists();
        if (! $summary) return $this->error($request, 'A final released discharge summary is required before document access.', 'DISCHARGE_SUMMARY_NOT_RELEASED', 404);
        return $this->error($request, 'Private discharge PDF/document streaming is not configured for this environment.', 'DISCHARGE_DOCUMENT_STREAM_NOT_CONFIGURED', 503);
    }

    public function followUp(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['available' => false, 'recommendations' => [], 'appointments' => [], 'message' => 'Follow-up recommendations and booked/confirmed appointments are shown only from their authoritative clinical and scheduling services.']);
    }

    public function billing(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['available' => false, 'summary' => null, 'message' => 'Admission billing is shown only from the canonical billing service after patient-level release. Payment status never changes clinical discharge state.']);
    }

    public function visitorInformation(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        if (! $this->admissionQuery($context)->where('e.id', $id)->exists()) return $this->error($request, 'Admission not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['available'=>false,'policy'=>null,'message'=>'Visitor and ward guidelines are shown only from approved hospital policy content. No universal visiting hours are inferred.']);
    }

    public function serviceRequests(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->activeAdmission($context, $id)) return $this->error($request, 'A current active admission is required for service requests.', 'ADMISSION_NOT_ACTIVE', 409);
        $rows = DB::table('patient_inpatient_service_requests')->where('tenant_id',$context['tenant_id'])->where('portal_account_id',$context['account_id'])->where('inpatient_encounter_id',$id)->orderByDesc('submitted_at')->paginate($this->perPage($request));
        return $this->paginated($request, $rows->items(), $rows);
    }

    public function createServiceRequest(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->activeAdmission($context, $id)) return $this->error($request, 'A current active admission is required for service requests.', 'ADMISSION_NOT_ACTIVE', 409);
        $data = $request->validate(['category'=>'required|in:housekeeping,comfort,information,non_urgent_support,other','message'=>'required|string|max:1000','idempotency_key'=>'required|string|max:160']);
        $patientId = $this->admissionQuery($context)->where('e.id',$id)->value('e.patient_id');
        $row = DB::table('patient_inpatient_service_requests')->where('tenant_id',$context['tenant_id'])->where('portal_account_id',$context['account_id'])->where('inpatient_encounter_id',$id)->where('idempotency_key',$data['idempotency_key'])->first();
        if (! $row) { $row = (object) array_merge($data, ['id'=>(string)Str::uuid(),'tenant_id'=>$context['tenant_id'],'portal_account_id'=>$context['account_id'],'patient_id'=>$patientId,'inpatient_encounter_id'=>$id,'status'=>'submitted','submitted_at'=>now(),'updated_at'=>now()]); DB::table('patient_inpatient_service_requests')->insert((array)$row); }
        return $this->ok($request, ['request' => $row, 'urgent_help' => 'This is not an emergency or nurse-call channel. Contact the ward directly for urgent help.'], 201);
    }

    public function mealRequests(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->activeAdmission($context, $id)) return $this->error($request, 'A current active admission is required for meal requests.', 'ADMISSION_NOT_ACTIVE', 409);
        $rows = DB::table('patient_inpatient_meal_requests')->where('tenant_id',$context['tenant_id'])->where('portal_account_id',$context['account_id'])->where('inpatient_encounter_id',$id)->orderByDesc('submitted_at')->paginate($this->perPage($request));
        return $this->paginated($request, $rows->items(), $rows);
    }

    public function createMealRequest(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        if (! $this->activeAdmission($context, $id)) return $this->error($request, 'A current active admission is required for meal requests.', 'ADMISSION_NOT_ACTIVE', 409);
        $data = $request->validate(['meal_period'=>'required|in:breakfast,lunch,dinner,snack,other','message'=>'nullable|string|max:1000','idempotency_key'=>'required|string|max:160']);
        $patientId = $this->admissionQuery($context)->where('e.id',$id)->value('e.patient_id');
        $row = DB::table('patient_inpatient_meal_requests')->where('tenant_id',$context['tenant_id'])->where('portal_account_id',$context['account_id'])->where('inpatient_encounter_id',$id)->where('idempotency_key',$data['idempotency_key'])->first();
        if (! $row) { $row = (object) array_merge($data, ['id'=>(string)Str::uuid(),'tenant_id'=>$context['tenant_id'],'portal_account_id'=>$context['account_id'],'patient_id'=>$patientId,'inpatient_encounter_id'=>$id,'status'=>'submitted','submitted_at'=>now(),'updated_at'=>now()]); DB::table('patient_inpatient_meal_requests')->insert((array)$row); }
        return $this->ok($request, ['request' => $row, 'review' => 'Diet, fasting, allergy and texture/swallow rules must be confirmed by the hospital dietary service. This request is not automatically approved.'], 201);
    }

    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function admissionQuery(array $context) { return DB::table('inpatient_encounters as e')->leftJoin('hospitals as h','h.id','=','e.hospital_id')->leftJoin('inpatient_departments as d','d.id','=','e.department_id')->where('e.tenant_id',$context['tenant_id'])->whereIn('e.patient_id',$context['patient_ids'])->select(['e.*','h.name as hospital_name','d.name as department_name']); }
    private function currentQuery(array $context) { return $this->admissionQuery($context)->whereIn('e.status',['admitted','active','in_progress','ongoing','occupied']); }
    private function historyQuery(array $context) { return $this->admissionQuery($context)->whereNotIn('e.status',['draft','planned','cancelled']); }
    private function activeAdmission(array $context, string $id): bool { return $this->currentQuery($context)->where('e.id',$id)->exists(); }
    private function admission(array $context, object $row): array { return ['id'=>(string)$row->id,'admission_number'=>$row->admission_number,'status'=>$row->status,'admitted_at'=>$row->admitted_at,'hospital'=>$row->hospital_id?['id'=>(string)$row->hospital_id,'name'=>$row->hospital_name]:null,'department'=>$row->department_name,'read_only'=>true,'links'=>['location'=>'/patient/admissions/'.$row->id.'/location','care_team'=>'/patient/admissions/'.$row->id.'/care-team','care_summary'=>'/patient/admissions/'.$row->id.'/care-summary','discharge'=>'/patient/admissions/'.$row->id.'/discharge']]; }
    private function releasedClinical(array $context, string $id, array $types) { return DB::table('clinical_record_releases as r')->where('r.tenant_id',$context['tenant_id'])->whereIn('r.patient_id',$context['patient_ids'])->where('r.resource_id',$id)->whereIn('r.resource_type',$types)->where('r.release_status','released')->whereNotNull('r.released_at')->orderByDesc('r.released_at'); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page',25),1),100); }
    private function paginated(Request $request, mixed $data, mixed $rows): JsonResponse { return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]); }
    private function ok(Request $request, mixed $data, int $status=200): JsonResponse { return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
    private function error(Request $request, string $message, string $code, int $status): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
    private function forbidden(Request $request): JsonResponse { return $this->error($request,'A verified, active patient portal identity is required.','PATIENT_PORTAL_FORBIDDEN',403); }
}
