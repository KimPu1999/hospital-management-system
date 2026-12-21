<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Patient-only telemedicine boundary. It reuses canonical appointments,
 * practitioners, encounters and releases. Media credentials are never
 * manufactured here; a verified provider must be configured first.
 */
final class PatientTelemedicineController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function dashboard(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $upcoming = $this->appointmentQuery($context)->whereIn('a.status', ['requested', 'confirmed', 'checked_in', 'waiting', 'called', 'in_consultation'])->where('a.starts_at', '>=', now())->orderBy('a.starts_at')->limit(5)->get();
        $history = $this->appointmentQuery($context)->whereIn('a.status', ['completed', 'cancelled', 'no_show'])->orderByDesc('a.starts_at')->limit(5)->get();
        return $this->ok($request, [
            'availability' => 'available',
            'upcoming' => $upcoming->map(fn ($row) => $this->appointment($context, $row))->values(),
            'history' => $history->map(fn ($row) => $this->appointment($context, $row))->values(),
            'counts' => ['upcoming' => $upcoming->count(), 'history' => $history->count()],
            'media' => ['status' => 'not_configured', 'message' => 'A verified video provider, TURN policy and signaling service are required before a room can be opened.'],
            'emergency_notice' => 'Telemedicine is not an emergency service. Contact the hospital or local emergency service for urgent help.',
        ]);
    }

    public function doctors(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $query = DB::table('practitioners as p')
            ->join('telemedicine_appointment_links as l', 'l.practitioner_id', '=', 'p.id')
            ->join('appointments as a', function ($join) use ($context): void { $join->on('a.id', '=', 'l.appointment_id')->where('a.tenant_id', $context['tenant_id']); })
            ->leftJoin('hospitals as h', 'h.id', '=', 'a.hospital_id')
            ->leftJoin('departments as d', 'd.id', '=', 'a.department_id')
            ->where('p.tenant_id', $context['tenant_id'])->where('p.status', 'active')->whereNotIn('l.status', ['cancelled', 'closed'])
            ->select(['p.id', 'p.doctor_code', 'p.professional_title', 'p.english_full_name', 'p.myanmar_full_name', 'p.biography', 'h.id as hospital_id', 'h.name as hospital_name', 'd.id as department_id', 'd.name as department_name'])->distinct();
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('p.english_full_name', 'ilike', '%'.$request->string('search')->toString().'%')->orWhere('p.myanmar_full_name', 'ilike', '%'.$request->string('search')->toString().'%'));
        $rows = $query->orderBy('p.english_full_name')->paginate($this->perPage($request));
        return $this->paginated($request, collect($rows->items())->map(fn ($row) => ['id'=>(string)$row->id,'doctor_code'=>$row->doctor_code,'title'=>$row->professional_title,'name'=>$row->english_full_name ?: $row->myanmar_full_name,'myanmar_name'=>$row->myanmar_full_name,'biography'=>$row->biography,'hospital'=>$row->hospital_id?['id'=>(string)$row->hospital_id,'name'=>$row->hospital_name]:null,'department'=>$row->department_id?['id'=>(string)$row->department_id,'name'=>$row->department_name]:null,'availability'=>'published appointment links only'])->values(), $rows);
    }

    public function appointments(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $query = $this->appointmentQuery($context)->orderByDesc('a.starts_at');
        if ($request->filled('status')) $query->where('a.status', $request->string('status')->toString());
        $rows = $query->paginate($this->perPage($request));
        return $this->paginated($request, collect($rows->items())->map(fn ($row) => $this->appointment($context, $row))->values(), $rows);
    }

    public function appointmentDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Online appointment is not available in this verified patient context.', 'NOT_FOUND', 404);
        return $this->ok($request, ['appointment' => $this->appointment($context, $row), 'consent' => $this->consentResource($context, $row), 'payment' => ['status' => 'available_from_canonical_billing', 'checkout' => 'use_patient_billing_service']]);
    }

    public function checkIn(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Online appointment not found.', 'NOT_FOUND', 404);
        $eligibility = $this->eligibility($context, $row);
        if (! $eligibility['eligible']) return $this->error($request, 'Appointment is not eligible for telemedicine check-in.', (string)$eligibility['reason'], 409);
        $data = $request->validate(['idempotency_key' => ['required', 'string', 'max:160']]);
        $waiting = DB::transaction(function () use ($context, $row, $data, $request): object {
            $existing = DB::table('telemedicine_waiting_room_entries')->where('tenant_id', $context['tenant_id'])->where('appointment_link_id', $row->appointment_link_id)->whereIn('status', ['waiting', 'admitted'])->lockForUpdate()->first();
            if ($existing) return $existing;
            DB::table('appointment_check_ins')->insertOrIgnore(['id'=>(string)Str::uuid(),'appointment_id'=>$row->id,'checked_in_by'=>null,'checked_in_at'=>now(),'verification_status'=>'pending']);
            $id = (string) Str::uuid();
            DB::table('telemedicine_waiting_room_entries')->insert(['id'=>$id,'tenant_id'=>$context['tenant_id'],'appointment_link_id'=>$row->appointment_link_id,'entered_at'=>now(),'status'=>'waiting']);
            DB::table('audit_logs')->insert(['id'=>(string)Str::uuid(),'actor_id'=>$request->user()->getAuthIdentifier(),'tenant_id'=>$context['tenant_id'],'action'=>'patient.telemedicine.checkin.requested','resource_type'=>'appointment','resource_id'=>$row->id,'request_id'=>$request->header('X-Request-ID'),'metadata'=>json_encode(['idempotency_key'=>$data['idempotency_key'],'verification'=>'staff_required']),'created_at'=>now()]);
            return DB::table('telemedicine_waiting_room_entries')->where('id',$id)->first();
        });
        return $this->ok($request, ['waiting_room' => $waiting, 'state' => 'waiting', 'admission' => 'staff_required', 'media' => 'not_started'], 202);
    }

    public function consent(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Online appointment not found.', 'NOT_FOUND', 404);
        return $this->ok($request, ['consent' => $this->consentResource($context, $row)]);
    }

    public function recordConsent(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Online appointment not found.', 'NOT_FOUND', 404);
        $data = $request->validate(['decision' => ['required', 'in:accepted,declined'], 'locale' => ['required', 'in:en,my'], 'template_version' => ['required', 'string', 'max:80']]);
        $template = DB::table('consent_types as t')->join('consent_document_versions as v','v.consent_type_id','=','t.id')->whereIn('t.code',['telemedicine','telemedicine_consultation'])->where('v.version',$data['template_version'])->where('v.language',$data['locale'])->first(['t.id as consent_type_id','v.id as document_version_id','v.version']);
        if (! $template) return $this->error($request, 'The hospital has not published an approved telemedicine consent in this language/version.', 'TELEMEDICINE_CONSENT_NOT_CONFIGURED', 503);
        $record = DB::transaction(function () use ($context, $row, $data, $template, $request): object {
            $accepted = $data['decision'] === 'accepted';
            $consentId = (string) Str::uuid();
            DB::table('patient_consents')->insert(['id'=>$consentId,'patient_id'=>$row->patient_id,'consent_type_id'=>$template->consent_type_id,'document_version_id'=>$template->document_version_id,'decision'=>$accepted?'granted':'declined','capture_method'=>'patient_portal','representative_user_id'=>null,'effective_at'=>now(),'withdrawn_at'=>null]);
            $id = (string) Str::uuid();
            DB::table('telemedicine_consent_records')->insert(['id'=>$id,'tenant_id'=>$context['tenant_id'],'appointment_id'=>$row->id,'appointment_link_id'=>$row->appointment_link_id,'patient_id'=>$row->patient_id,'portal_account_id'=>$context['account_id'],'patient_consent_id'=>$consentId,'consent_code'=>'telemedicine_consultation','template_version'=>$template->version,'locale'=>$data['locale'],'decision'=>$data['decision'],'accepted_at'=>$accepted?now():null,'captured_by'=>$request->user()->getAuthIdentifier(),'evidence_hash'=>hash('sha256', json_encode(['appointment'=>$row->id,'patient'=>$row->patient_id,'version'=>$template->version,'locale'=>$data['locale'],'decision'=>$data['decision']], JSON_THROW_ON_ERROR)),'created_at'=>now(),'updated_at'=>now()]);
            return DB::table('telemedicine_consent_records')->where('id',$id)->first();
        });
        return $this->ok($request, ['consent' => $record, 'eligible_for_check_in' => $record->decision === 'accepted'], 201);
    }

    public function waitingRoom(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Online appointment not found.', 'NOT_FOUND', 404);
        $entry = DB::table('telemedicine_waiting_room_entries')->where('tenant_id',$context['tenant_id'])->where('appointment_link_id',$row->appointment_link_id)->orderByDesc('entered_at')->first();
        $session = DB::table('telemedicine_sessions')->where('tenant_id',$context['tenant_id'])->where('appointment_id',$row->id)->orderByDesc('created_at')->first();
        return $this->ok($request, ['appointment'=>$this->appointment($context,$row),'waiting_room'=>['state'=>$entry?->status ?: 'check_in_required','entry'=>$entry,'other_patients_visible'=>false],'session'=>$session?['id'=>(string)$session->id,'status'=>$session->status,'media_status'=>$session->media_status,'join_available'=>false]:null,'message'=>$entry?->status === 'admitted' ? 'The hospital may admit this patient when staff verification is complete.' : 'Check in during the server-side appointment window. Hospital staff admission is required.']);
    }

    public function joinSession(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $session = DB::table('telemedicine_sessions as s')->join('appointments as a','a.id','=','s.appointment_id')->where('s.tenant_id',$context['tenant_id'])->where('s.id',$id)->whereIn('a.patient_id',$context['patient_ids'])->first(['s.*','a.patient_id']);
        if (! $session) return $this->error($request, 'Telemedicine session is not available in this verified patient context.', 'NOT_FOUND', 404);
        return $this->error($request, 'Video session access is unavailable until an approved provider, signaling service and short-lived participant grant are configured. No media credential was issued.', 'VIDEO_PROVIDER_NOT_CONFIGURED', 503);
    }

    public function leaveSession(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $session = DB::table('telemedicine_sessions as s')->join('appointments as a','a.id','=','s.appointment_id')->where('s.tenant_id',$context['tenant_id'])->where('s.id',$id)->whereIn('a.patient_id',$context['patient_ids'])->first(['s.id','s.status']);
        if (! $session) return $this->error($request, 'Telemedicine session is not available in this verified patient context.', 'NOT_FOUND', 404);
        DB::table('telemedicine_session_participants')->where('tenant_id',$context['tenant_id'])->where('session_id',$id)->where('portal_account_id',$context['account_id'])->whereNull('left_at')->update(['left_at'=>now()]);
        return $this->ok($request, ['session_id'=>$id,'media_status'=>'disconnected','clinical_state'=>$session->status,'clinical_completion_unchanged'=>true]);
    }

    public function summary(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Consultation is not available in this verified patient context.', 'NOT_FOUND', 404);
        $encounterId = DB::table('telemedicine_sessions')->where('tenant_id',$context['tenant_id'])->where('appointment_id',$row->id)->value('encounter_id');
        $release = DB::table('clinical_record_releases')->where('tenant_id',$context['tenant_id'])->where('patient_id',$row->patient_id)->whereIn('resource_type',['telemedicine_consultation_summary','consultation_summary','encounter'])->whereIn('resource_id',array_values(array_filter([$row->id,$encounterId])))->where('release_status','released')->whereNotNull('released_at')->orderByDesc('released_at')->first(['id','resource_type','record_version','released_at','policy_reference']);
        return $this->ok($request, ['available'=>(bool)$release,'appointment'=>$this->appointment($context,$row),'release'=>$release,'message'=>$release?'A clinician-approved released summary is available through the clinical record service.':'No clinician-approved released consultation summary is available. Draft notes are never shown.']);
    }

    public function documents(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $row = $this->appointmentQuery($context)->where('a.id', $id)->first();
        if (! $row) return $this->error($request, 'Consultation is not available in this verified patient context.', 'NOT_FOUND', 404);
        return $this->ok($request, ['documents'=>[],'available'=>false,'message'=>'Only released consultation documents from the canonical records service appear here. No media credentials or draft documents are exposed.']);
    }

    private function appointmentQuery(array $context)
    {
        return DB::table('appointments as a')->join('telemedicine_appointment_links as l','l.appointment_id','=','a.id')->leftJoin('hospitals as h','h.id','=','a.hospital_id')->leftJoin('branches as b','b.id','=','a.branch_id')->leftJoin('departments as d','d.id','=','a.department_id')->leftJoin('practitioners as p','p.id','=','a.practitioner_id')->where('a.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->whereNotIn('l.status',['cancelled','closed'])->select(['a.*','l.id as appointment_link_id','l.status as telemedicine_link_status','h.name as hospital_name','b.name as branch_name','d.name as department_name','p.professional_title','p.english_full_name','p.myanmar_full_name']);
    }

    private function appointment(array $context, object $row): array
    {
        $session = DB::table('telemedicine_sessions')->where('tenant_id',$context['tenant_id'])->where('appointment_id',$row->id)->orderByDesc('created_at')->first(['id','status','media_status']);
        return ['id'=>(string)$row->id,'reference'=>$row->appointment_reference,'status'=>$row->status,'starts_at'=>$row->starts_at,'ends_at'=>$row->ends_at,'consultation_type'=>$row->appointment_type,'reason_available'=>false,'hospital'=>$row->hospital_id?['id'=>(string)$row->hospital_id,'name'=>$row->hospital_name]:null,'branch'=>$row->branch_id?['id'=>(string)$row->branch_id,'name'=>$row->branch_name]:null,'department'=>$row->department_id?['id'=>(string)$row->department_id,'name'=>$row->department_name]:null,'doctor'=>$row->practitioner_id?['id'=>(string)$row->practitioner_id,'title'=>$row->professional_title,'name'=>$row->english_full_name?:$row->myanmar_full_name]:null,'consent'=>$this->consentResource($context,$row),'session'=>$session?['id'=>(string)$session->id,'status'=>$session->status,'media_status'=>$session->media_status]:null];
    }

    private function consentResource(array $context, object $row): array
    {
        $record = DB::table('telemedicine_consent_records')->where('tenant_id',$context['tenant_id'])->where('appointment_id',$row->id)->where('portal_account_id',$context['account_id'])->whereNull('withdrawn_at')->orderByDesc('created_at')->first(['id','template_version','locale','decision','accepted_at','withdrawn_at']);
        $template = DB::table('consent_types as t')->join('consent_document_versions as v','v.consent_type_id','=','t.id')->whereIn('t.code',['telemedicine','telemedicine_consultation'])->orderByDesc('v.version')->first(['t.code','v.version','v.language','v.document_key']);
        return ['required'=>true,'record'=>$record,'approved_template'=>$template,'status'=>$record?->decision === 'accepted' ? 'accepted' : 'required'];
    }

    private function eligibility(array $context, object $row): array
    {
        $now = now(); $open = Carbon::parse($row->starts_at)->subMinutes(max((int)env('MEDICORE_PATIENT_CHECKIN_LEAD_MINUTES',1440),0)); $close = Carbon::parse($row->ends_at)->addMinutes(max((int)env('MEDICORE_PATIENT_CHECKIN_GRACE_MINUTES',120),0));
        if (! in_array($row->status,['requested','confirmed'],true)) return ['eligible'=>false,'reason'=>'APPOINTMENT_STATUS_NOT_ELIGIBLE'];
        if ($now->lt($open) || $now->gt($close)) return ['eligible'=>false,'reason'=>'OUTSIDE_CHECKIN_WINDOW'];
        if ($this->consentResource($context,$row)['status'] !== 'accepted') return ['eligible'=>false,'reason'=>'TELEMEDICINE_CONSENT_REQUIRED'];
        return ['eligible'=>true,'reason'=>null];
    }
    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page',25),1),100); }
    private function paginated(Request $request,mixed $data,mixed $rows):JsonResponse{return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);}
    private function ok(Request $request,mixed $data,int $status=200):JsonResponse{return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status);}
    private function error(Request $request,string $message,string $code,int $status):JsonResponse{return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status);}
    private function forbidden(Request $request):JsonResponse{return $this->error($request,'A verified, active patient portal identity is required.','PATIENT_PORTAL_FORBIDDEN',403);}
}
