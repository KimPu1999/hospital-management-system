<?php
namespace App\Http\Controllers\Api;

use App\Events\AppointmentUpdated;
use App\Services\AppointmentBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Str;
use App\Models\Appointment;

/** Phase 23 boundary. Patient data is not fabricated and staff APIs are not exposed to portal callers. */
class PatientPortalController
{
    public function __construct(private readonly AppointmentBookingService $booking) {}

    public function health(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['service' => 'patient-portal', 'status' => 'available'], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function me(Request $request): JsonResponse
    {
        if (! $request->user()) return $this->error('Unauthenticated.', 'UNAUTHENTICATED', 401, $request);
        $account = $this->accountQuery($request)->first(['id', 'tenant_id', 'status', 'preferred_locale', 'theme']);
        $canonicalLink = $account && DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('tenant_id', $account->tenant_id)->where('verification_status', 'verified')->where('is_active', true)->exists();
        $linkStatus = ! $account ? 'unlinked' : ($canonicalLink ? 'linked' : ($account->status === 'active' ? 'pending_link' : 'pending_verification'));
        return response()->json(['success' => true, 'data' => ['user' => ['id' => $request->user()->id, 'name' => $request->user()->name, 'email' => $request->user()->email], 'account' => $account, 'link_status' => $linkStatus], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function identityStatus(Request $request): JsonResponse
    {
        if (! $request->user()) return $this->error('Unauthenticated.', 'UNAUTHENTICATED', 401, $request);
        $account = DB::table('patient_portal_accounts')->where('user_id', $request->user()->getAuthIdentifier())->first(['id', 'tenant_id', 'status', 'created_at']);
        if (! $account) {
            return response()->json(['success' => true, 'data' => ['state' => 'unlinked', 'account' => null, 'verified_links' => 0, 'recovery' => ['available' => false, 'reason' => 'HOSPITAL_ASSISTED_LINK_REQUIRED']]], 200);
        }
        $verifiedLinks = DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('tenant_id', $account->tenant_id)->where('verification_status', 'verified')->where('is_active', true)->count();
        $state = $account->status === 'active' && $verifiedLinks > 0 ? 'verified' : ($account->status === 'active' ? 'pending_link' : 'pending_verification');
        return response()->json(['success' => true, 'data' => ['state' => $state, 'account' => $account, 'verified_links' => $verifiedLinks, 'recovery' => ['available' => $state !== 'verified', 'methods' => ['hospital_assisted', 'document_review', 'contact_plus_evidence']]]], 200);
    }

    public function requestIdentityRecovery(Request $request): JsonResponse
    {
        if (! $request->user()) return $this->error('Unauthenticated.', 'UNAUTHENTICATED', 401, $request);
        $account = DB::table('patient_portal_accounts')->where('user_id', $request->user()->getAuthIdentifier())->first(['id', 'tenant_id', 'status']);
        if (! $account) return $this->error('A hospital-assisted patient identity link is required. No automatic verification was performed.', 'IDENTITY_LINK_REQUIRED', 409, $request);
        $verified = DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('tenant_id', $account->tenant_id)->where('verification_status', 'verified')->where('is_active', true)->exists();
        if ($account->status === 'active' && $verified) return $this->error('This patient identity is already verified and active.', 'IDENTITY_ALREADY_VERIFIED', 409, $request);
        $data = $request->validate(['method' => ['required', 'in:hospital_assisted,document_review,contact_plus_evidence']]);
        $pending = DB::table('patient_identity_verification_requests')->where('portal_account_id', $account->id)->whereIn('status', ['pending', 'submitted', 'under_review'])->exists();
        if ($pending) return $this->error('An identity verification request is already in progress.', 'VERIFICATION_PENDING', 409, $request);
        $id = (string) Str::uuid();
        DB::table('patient_identity_verification_requests')->insert(['id' => $id, 'tenant_id' => $account->tenant_id, 'portal_account_id' => $account->id, 'status' => 'pending', 'method' => $data['method'], 'submitted_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Identity recovery request submitted for authorized hospital review. No identity was automatically verified.', 'data' => ['id' => $id, 'status' => 'pending']], 202);
    }

    public function context(Request $request): JsonResponse
    {
        if (! $request->user()) return $this->error('Unauthenticated.', 'UNAUTHENTICATED', 401, $request);
        $links = DB::table('patient_account_links as l')
            ->join('patient_portal_accounts as a', 'a.id', '=', 'l.portal_account_id')
            ->join('patients as p', 'p.id', '=', 'l.patient_id')
            ->leftJoin('patient_names as n', function ($join): void { $join->on('n.patient_id', '=', 'p.id')->where('n.is_current', true); })
            ->where('a.user_id', $request->user()->getAuthIdentifier())
            ->where('l.verification_status', 'verified')->where('l.is_active', true)
            ->get(['l.id as link_id', 'l.tenant_id', 'p.id as patient_id', 'p.canonical_mrn', 'p.status', 'n.preferred_name', 'n.english_full_name', 'n.myanmar_full_name']);
        return response()->json(['success' => true, 'data' => ['contexts' => $links->map(fn ($link) => ['id' => $link->link_id, 'tenant_id' => $link->tenant_id, 'patient_id' => $link->patient_id, 'mrn' => $link->canonical_mrn, 'status' => $link->status, 'display_name' => $link->preferred_name ?: $link->english_full_name ?: $link->myanmar_full_name])->values()], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function preferences(Request $request): JsonResponse
    {
        if (! $request->user()) return $this->error('Unauthenticated.', 'UNAUTHENTICATED', 401, $request);
        $account = $this->accountQuery($request)->first();
        if (! $account) return $this->error('A verified patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $preferences = DB::table('patient_portal_preferences')->where('portal_account_id', $account->id)->first();
        return response()->json(['success' => true, 'data' => $preferences ?: ['locale' => $account->preferred_locale, 'timezone' => 'Asia/Yangon', 'theme' => $account->theme, 'notification_settings' => (object) []], 'meta' => ['request_id' => $request->header('X-Request-ID')] ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        if (! $request->user()) return $this->error('Unauthenticated.', 'UNAUTHENTICATED', 401, $request);
        $account = $this->accountQuery($request)->first();
        if (! $account) return $this->error('A verified patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $data = $request->validate(['locale' => ['sometimes', 'in:en,my'], 'timezone' => ['sometimes', 'string', 'max:64'], 'theme' => ['sometimes', 'in:system,light,dark'], 'notification_settings' => ['sometimes', 'array']]);
        DB::transaction(function () use ($account, $data): void {
            DB::table('patient_portal_preferences')->updateOrInsert(['portal_account_id' => $account->id], $data + ['tenant_id' => $account->tenant_id, 'updated_at' => now()]);
            DB::table('patient_portal_accounts')->where('id', $account->id)->update(array_filter(['preferred_locale' => $data['locale'] ?? null, 'theme' => $data['theme'] ?? null, 'updated_at' => now()], fn ($value) => $value !== null));
        });
        return $this->preferences($request);
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        if ($denied = $this->denyNonPatient($request)) return $denied;
        [$tenant, $patientIds] = $this->patientContext($request);
        if ($resource === 'profile') return response()->json(['success'=>true,'data'=>['user'=>$request->user(),'patients'=>DB::table('patient_account_links as l')->join('patient_portal_accounts as a','a.id','=','l.portal_account_id')->join('patients as p','p.id','=','l.patient_id')->leftJoin('patient_names as n',function($join){$join->on('n.patient_id','=','p.id')->where('n.is_current',true);})->where('a.user_id',$request->user()->getAuthIdentifier())->where('l.tenant_id',$tenant)->where('a.status','active')->where('l.verification_status','verified')->where('l.is_active',true)->get(['p.id','p.canonical_mrn','p.status','n.english_full_name','n.myanmar_full_name'])]]);
        $query = match ($resource) {
            'appointments' => DB::table('appointments as a')->leftJoin('hospitals as h','h.id','=','a.hospital_id')->leftJoin('branches as b','b.id','=','a.branch_id')->leftJoin('departments as d','d.id','=','a.department_id')->leftJoin('practitioners as p','p.id','=','a.practitioner_id')->where('a.tenant_id',$tenant)->whereIn('a.patient_id',$patientIds)->orderBy('a.starts_at')->select(['a.*','h.name as hospital_name','b.name as branch_name','d.name as department_name','p.doctor_code','p.professional_title','p.english_full_name as practitioner_english_name','p.myanmar_full_name as practitioner_myanmar_name']),
            'prescriptions' => DB::table('prescriptions')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereNotNull('signed_at')->whereNull('cancelled_at')->orderByDesc('signed_at'),
            'health-records/laboratory-results' => DB::table('laboratory_diagnostic_reports')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereNotNull('released_at')->orderByDesc('released_at'),
            'health-records/radiology-reports' => DB::table('radiology_reports')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereNotNull('released_at')->orderByDesc('released_at'),
            'notifications' => DB::table('notification_recipients as r')->join('notification_events as e','e.id','=','r.event_id')->where('r.tenant_id',$tenant)->where('r.patient_account_id',DB::table('patient_portal_accounts')->where('tenant_id',$tenant)->where('user_id',$request->user()->getAuthIdentifier())->value('id'))->orderByDesc('r.created_at'),
            default => null,
        };
        if ($resource === 'dashboard') return response()->json(['success'=>true,'data'=>['appointments'=>(int)DB::table('appointments')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereIn('status',['requested','confirmed','checked_in','waiting','called'])->count(),'prescriptions'=>(int)DB::table('prescriptions')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereNotNull('signed_at')->whereNull('cancelled_at')->count(),'laboratory_results'=>(int)DB::table('laboratory_diagnostic_reports')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereNotNull('released_at')->count(),'radiology_reports'=>(int)DB::table('radiology_reports')->where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->whereNotNull('released_at')->count()]]);
        if ($query === null) return response()->json(['success'=>true,'data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
        $rows=$query->paginate(min(max($request->integer('per_page',25),1),100));
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>$rows->items(),'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        if ($denied = $this->denyNonPatient($request)) return $denied;
        [$tenant, $patientIds] = $this->patientContext($request);
        if ($resource === 'appointments') {
            $data=$request->validate(['patient_id'=>'required|uuid','practitioner_id'=>'required|uuid','hospital_id'=>'required|uuid','branch_id'=>'nullable|uuid','department_id'=>'nullable|uuid','service_id'=>'nullable|uuid','starts_at'=>'required|date','ends_at'=>'required|date|after:starts_at','booking_channel'=>'nullable|string|max:24','appointment_type'=>'nullable|string|max:24','reason'=>'nullable|string','idempotency_key'=>'required|string|max:120']);
            if(!in_array($data['patient_id'],$patientIds,true)) return $this->error('Patient is not linked to this verified portal account.','PATIENT_CONTEXT_FORBIDDEN',403,$request);
            ['appointment' => $appointment, 'created' => $created] = $this->booking->book($tenant, $data, $request->user()->getAuthIdentifier(), 'patient_portal');
            if ($created) event(new AppointmentUpdated($tenant, (string) $appointment->hospital_id, (string) $appointment->id, 1, 'appointment.created'));
            return response()->json(['success'=>true,'message'=>$created ? 'Appointment request submitted' : 'Appointment request already exists','data'=>$appointment], $created ? 201 : 200);
        }
        if ($resource === 'support/tickets') {
            $data=$request->validate(['category'=>'required|string|max:80','subject'=>'required|string|max:240']); $account=DB::table('patient_portal_accounts')->where('user_id',$request->user()->getAuthIdentifier())->where('tenant_id',$tenant)->first(); if(!$account)return $this->error('A patient portal account is required for support.','PATIENT_ACCOUNT_REQUIRED',422,$request); $id=Str::uuid(); DB::table('support_tickets')->insert(['id'=>$id,'tenant_id'=>$tenant,'patient_account_id'=>$account->id,'category'=>$data['category'],'subject'=>$data['subject'],'status'=>'open','priority'=>'normal','created_at'=>now()]); return response()->json(['success'=>true,'message'=>'Support ticket created','data'=>DB::table('support_tickets')->where('id',$id)->first()],201);
        }
        return response()->json(['success'=>false,'message'=>"{$resource} requires an authenticated patient account, verified patient link, active patient context, consent scope, and configured authoritative service. No clinical, appointment, payment, insurance, message, or notification record was created.",'code'=>'PATIENT_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        if ($denied = $this->denyNonPatient($request)) return $denied;
        return response()->json(['success'=>false,'message'=>"{$resource} record is not available or is not released to this patient context.",'code'=>'PATIENT_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        if ($denied = $this->denyNonPatient($request)) return $denied;
        [$tenant, $patientIds] = $this->patientContext($request);
        if ($resource === 'appointments' && in_array($action,['cancel','reschedule','check-in'],true)) {
            $appointment=Appointment::where('tenant_id',$tenant)->whereIn('patient_id',$patientIds)->lockForUpdate()->find($id); if(!$appointment)return $this->error('Appointment not found.','NOT_FOUND',404,$request);
            if($action==='cancel'){if(in_array($appointment->status,['completed','cancelled','no_show'],true))return $this->error('Appointment cannot be cancelled in its current state.','INVALID_STATE',409,$request);$appointment->update(['status'=>'cancelled']);}
            elseif($action==='check-in'){if(!in_array($appointment->status,['requested','confirmed'],true))return $this->error('Appointment is not eligible for check-in.','INVALID_STATE',409,$request);$appointment->update(['status'=>'checked_in']);}
            else { $data=$request->validate(['starts_at'=>'required|date','ends_at'=>'required|date|after:starts_at']);$busy=Appointment::where('tenant_id',$tenant)->where('practitioner_id',$appointment->practitioner_id)->where('id','<>',$appointment->id)->whereNotIn('status',['cancelled','expired','no_show'])->where('starts_at','<',$data['ends_at'])->where('ends_at','>',$data['starts_at'])->exists();if($busy)return $this->error('The selected appointment time is no longer available.','APPOINTMENT_CONFLICT',409,$request);$appointment->update($data+['status'=>'rescheduled']);}
            return response()->json(['success'=>true,'message'=>'Appointment '.$action.' completed','data'=>$appointment->fresh()]);
        }
        return response()->json(['success'=>false,'message'=>"{$resource} {$action} requires patient authorization, verified link, consent/release policy, and the configured authoritative service. No record or consent state was changed.",'code'=>'PATIENT_AUTHORIZATION_REQUIRED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function publicIndex(Request $request, string $resource, ?string $slug = null): JsonResponse
    {
        $query = match ($resource) {
            'hospitals' => DB::table('hospitals as h')->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'h.id')->where('dp.entity_type', 'hospital')->where('dp.status', 'published'); })->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'h.tenant_id')->where('t.is_active', true); })->select(['h.id', 'h.name', 'h.code', 'h.organization_id', 'dp.verified_at', 'dp.published_at']),
            'doctors' => DB::table('practitioners as p')
                ->join('directory_publications as dp', function ($join): void { $join->on('dp.entity_id', '=', 'p.id')->where('dp.entity_type', 'doctor')->where('dp.status', 'published'); })
                ->join('hospitals as h', 'h.id', '=', 'p.primary_hospital_id')
                ->join('directory_publications as hp', function ($join): void { $join->on('hp.entity_id', '=', 'h.id')->where('hp.entity_type', 'hospital')->where('hp.status', 'published'); })
                ->join('tenants as t', function ($join): void { $join->on('t.id', '=', 'p.tenant_id')->where('t.is_active', true); })
                ->where('p.status','active')
                ->select(['p.id','p.doctor_code','p.professional_title','p.english_full_name','p.myanmar_full_name','p.primary_hospital_id','dp.payload']),
            default => null,
        };
        if ($resource === 'hospitals' && $slug !== null) $query->where('code', $slug);
        if($query===null)return response()->json(['success'=>true,'message'=>"Published {$resource} only; no private or unverified directory data is exposed.",'data'=>[]]);
        $rows=$query->paginate(min(max($request->integer('per_page',25),1),100)); return response()->json(['success'=>true,'message'=>"Published {$resource} retrieved",'data'=>$rows->items(),'meta'=>['pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]);
    }
    public function auth(Request $request, string $action): JsonResponse
    {
        if ($action === 'register') {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
            $data = $request->validate(['name' => 'required|string|max:160', 'email' => 'required|email:rfc', 'password' => 'required|string|min:8|max:12|confirmed']);
            if (! User::where('email', $data['email'])->exists()) {
                User::forceCreate(['id' => (string) Str::uuid(), 'name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'is_active' => true, 'status' => 'pending_verification']);
            }
            return response()->json(['success' => true, 'message' => 'Registration received. Verify your identity and email before portal access is enabled.', 'data' => ['status' => 'pending_verification']], 202);
        }
        if ($action === 'login') {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
            $data = $request->validate(['email' => 'required|email:rfc', 'password' => 'required|string']);
            $user = User::where('email', strtolower(trim($data['email'])))->first();
            $linked = $user && $user->is_active && in_array($user->status ?? 'active', ['active'], true)
                && Hash::check($data['password'], $user->password)
                && DB::table('patient_portal_accounts as a')->join('patient_account_links as l', 'l.portal_account_id', '=', 'a.id')->where('a.user_id', $user->id)->where('a.status', 'active')->whereColumn('a.tenant_id', 'l.tenant_id')->where('l.verification_status', 'verified')->where('l.is_active', true)->exists();
            if (! $linked) return response()->json(['success' => false, 'message' => 'Unable to authenticate with the supplied credentials.', 'code' => 'INVALID_CREDENTIALS'], 401);
            $mfa = $this->mfaData((string) $user->id);
            if ($mfa['enabled'] || $mfa['required']) return response()->json(['success' => false, 'message' => 'Additional verification is required before this patient session can be created.', 'code' => 'MFA_REQUIRED', 'data' => ['mfa' => $mfa]], 409);
            $request->session()->regenerate();
            Auth::guard('web')->login($user);
            $this->recordSession($request, $user);
            return response()->json(['success' => true, 'message' => 'Login successful', 'data' => ['user' => $user, 'mfa' => $mfa]]);
        }
        if ($action === 'logout') {
            if (! Auth::guard('web')->check()) return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            DB::table('sessions')->where('session_hash', hash('sha256', $request->session()->getId()))->whereNull('revoked_at')->update(['revoked_at' => now()]);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return response()->json(['success' => true, 'message' => 'Logged out']);
        }
        if ($action === 'forgot-password') {
            $request->validate(['email' => 'required|email:rfc']);
            $email = strtolower(trim((string) $request->input('email')));
            $user = User::where('email', $email)->where('status', 'active')->first();
            if ($user) DB::table('password_reset_tokens')->updateOrInsert(['email' => $email], ['token_hash' => Hash::make(Str::random(64)), 'created_at' => now(), 'expires_at' => now()->addMinutes(30), 'used_at' => null]);
            return response()->json(['success' => true, 'message' => 'If the account exists, recovery instructions will be sent.']);
        }
        if ($action === 'reset-password') {
            $data = $request->validate(['email' => 'required|email:rfc', 'token' => 'required|string', 'password' => 'required|string|min:8|max:12|confirmed']);
            $reset = DB::table('password_reset_tokens')->where('email', strtolower(trim($data['email'])))->whereNull('used_at')->where('expires_at', '>', now())->first();
            if (! $reset || ! Hash::check($data['token'], $reset->token_hash)) return response()->json(['success' => false, 'message' => 'The password reset request is invalid or expired.', 'code' => 'RESET_TOKEN_INVALID'], 422);
            $user = User::where('email', strtolower(trim($data['email'])))->where('status', 'active')->first();
            if (! $user) return response()->json(['success' => false, 'message' => 'The password reset request is invalid or expired.', 'code' => 'RESET_TOKEN_INVALID'], 422);
            DB::transaction(function () use ($user, $data): void {
                $user->forceFill(['password' => Hash::make($data['password'])])->save();
                DB::table('password_reset_tokens')->where('email', $user->email)->update(['used_at' => now()]);
                DB::table('sessions')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            });
            return response()->json(['success' => true, 'message' => 'Password reset completed.']);
        }
        return response()->json(['success'=>false,'message'=>"Patient {$action} requires the configured patient identity and authentication service. No credential, session, or account state was changed.",'code'=>'PATIENT_AUTH_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }

    private function denyNonPatient(Request $request): ?JsonResponse
    {
        $query = DB::table('patient_portal_accounts as a')->join('patient_account_links as l', 'l.portal_account_id', '=', 'a.id')->where('a.user_id', $request->user()->getAuthIdentifier())->where('a.status', 'active')->whereColumn('a.tenant_id', 'l.tenant_id')->where('l.verification_status', 'verified')->where('l.is_active', true);
        if ($tenant = $request->header('X-Tenant-ID')) $query->where('l.tenant_id', $tenant);
        return $query->exists() ? null : response()->json(['success' => false, 'message' => 'A verified patient portal identity is required.', 'code' => 'PATIENT_PORTAL_FORBIDDEN'], 403);
    }

    private function accountQuery(Request $request)
    {
        return DB::table('patient_portal_accounts')->where('user_id', $request->user()->getAuthIdentifier())->where('status', 'active');
    }

    private function patientContext(Request $request): array { $query=DB::table('patient_portal_accounts as a')->join('patient_account_links as l','l.portal_account_id','=','a.id')->where('a.user_id',$request->user()->getAuthIdentifier())->where('a.status','active')->whereColumn('a.tenant_id','l.tenant_id')->where('l.verification_status','verified')->where('l.is_active',true); $tenant=$request->attributes->get('tenant_id') ?: $request->header('X-Tenant-ID'); if($tenant)$query->where('l.tenant_id',$tenant);$links=$query->get(['l.tenant_id','l.patient_id']);return [(string)($links->first()->tenant_id??''),$links->pluck('patient_id')->map(fn($id)=>(string)$id)->all()]; }
    private function mfaData(string $userId): array { $settings = DB::table('user_mfa_settings')->where('user_id', $userId)->first(['confirmed_at', 'disabled_at', 'enforcement_required']); return ['enabled' => (bool) ($settings?->confirmed_at && ! $settings?->disabled_at), 'required' => (bool) ($settings?->enforcement_required ?? false)]; }
    private function recordSession(Request $request, User $user): void { try { DB::table('sessions')->insert(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'session_hash' => hash('sha256', $request->session()->getId()), 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 500), 'last_active_at' => now(), 'expires_at' => now()->addMinutes((int) config('session.lifetime', 120)), 'created_at' => now()]); } catch (\Throwable) {} }
    private function error(string $message,string $code,int $status,Request $request): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
}
