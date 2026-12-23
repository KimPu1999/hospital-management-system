<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Native patient boundary. It deliberately does not share the browser's
 * cookie/CSRF login flow and never accepts a patient id from the client.
 */
final class MobilePatientController
{
    public function register(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'email' => 'required|email:rfc',
            'password' => 'required|string|min:12|max:128|confirmed',
            'terms_accepted' => 'accepted',
            'privacy_acknowledged' => 'accepted',
        ]);
        $key = 'mobile-register:'.sha1($data['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 3)) return $this->error('Please try again later.', 'RATE_LIMITED', 429, $request);

        try {
            DB::transaction(function () use ($data, $request): void {
                if (User::where('email', $data['email'])->exists()) return;
                User::forceCreate([
                    'id' => (string) Str::uuid(), 'name' => $data['name'], 'email' => $data['email'],
                    'password' => Hash::make($data['password']), 'is_active' => true, 'status' => 'pending_verification',
                ]);
                $this->securityEvent($request, 'mobile.registration.created', null, 'pending');
            });
        } catch (\Throwable $exception) {
            $message = strtolower($exception->getMessage());
            $duplicate = str_contains($message, 'duplicate') || str_contains($message, 'unique');
            if (! $duplicate) return $this->error('Registration service is temporarily unavailable. No account state was confirmed.', 'SERVICE_UNAVAILABLE', 503, $request);
        }
        RateLimiter::hit($key, 300);
        return response()->json(['success' => true, 'message' => 'Registration received. Complete the configured contact verification before sign-in.', 'data' => ['status' => 'pending_verification']], 202);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => 'required|email:rfc', 'password' => 'required|string|max:128', 'device_reference' => 'required|string|max:180', 'platform' => 'required|string|in:android,ios', 'device_name' => 'nullable|string|max:120']);
        $key = 'mobile-login:'.sha1($data['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->error('Unable to authenticate with the supplied credentials.', 'AUTHENTICATION_THROTTLED', 429, $request);
        }

        $user = User::where('email', $data['email'])->first();
        $valid = $user && $user->is_active && ! in_array($user->status ?? 'active', ['suspended', 'locked', 'deactivated'], true)
            && Hash::check($data['password'], $user->password);
        $account = $user ? DB::table('patient_portal_accounts')->where('user_id', $user->id)->where('status', 'active')->first() : null;
        $linked = $account && $this->verifiedLinks($account)->isNotEmpty();

        if (! $valid || ! $linked) {
            RateLimiter::hit($key, 60);
            $this->securityEvent($request, 'mobile.login.failure', $user?->id, 'failure');
            return $this->error('Unable to authenticate with the supplied credentials.', 'INVALID_CREDENTIALS', 401, $request);
        }

        if ($user->email_verified_at === null) {
            $this->securityEvent($request, 'mobile.login.verification_required', $user->id, 'denied');
            return $this->error('Complete the configured contact verification before signing in.', 'VERIFICATION_REQUIRED', 403, $request);
        }

        $mfa = $this->mfaData((string) $user->id);
        if ($mfa['enabled'] || $mfa['required']) {
            $this->securityEvent($request, 'mobile.login.mfa_required', $user->id, 'pending');
            return $this->error('Additional verification is required before this mobile session can be created.', 'MFA_REQUIRED', 409, $request, ['mfa' => $mfa]);
        }

        RateLimiter::clear($key);
        $device = $this->upsertDevice($account, $data);
        $token = $user->createToken('medicore-patient-mobile:'.$device->id, ['patient:portal'], now()->addDays(30));
        $user->forceFill(['last_login_at' => now()])->save();
        $this->securityEvent($request, 'mobile.login.success', $user->id, 'success');

        return response()->json([
            'success' => true,
            'message' => 'Mobile login successful',
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toISOString(),
                'user' => $this->userResource($user),
                'mfa' => $mfa,
                'contexts' => $this->contextList($user),
                'device' => ['id' => (string) $device->id, 'platform' => $device->platform, 'device_reference' => $device->device_reference],
            ],
            'meta' => ['request_id' => $request->header('X-Request-ID')],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) $token->delete();
        return response()->json(['success' => true, 'message' => 'Mobile session revoked', 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'user' => $this->userResource($request->user()),
            'mfa' => $this->mfaData((string) $request->user()->id),
            'contexts' => $this->contextList($request->user()),
        ], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()->where('name', 'like', 'medicore-patient-mobile:%')->orderByDesc('created_at')->get(['id', 'name', 'created_at', 'expires_at', 'last_used_at']);
        return response()->json(['success' => true, 'data' => ['sessions' => $tokens->map(fn ($token) => ['id' => (string) $token->id, 'device_id' => Str::after($token->name, 'medicore-patient-mobile:'), 'created_at' => $token->created_at, 'last_used_at' => $token->last_used_at, 'expires_at' => $token->expires_at, 'current' => $token->id === $request->user()->currentAccessToken()?->id])->values()], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function revokeSession(Request $request, string $id): JsonResponse
    {
        $changed = $request->user()->tokens()->where('id', $id)->where('name', 'like', 'medicore-patient-mobile:%')->delete();
        if (! $changed) return $this->error('Session was not found or is already revoked.', 'NOT_FOUND', 404, $request);
        $this->securityEvent($request, 'mobile.session.revoked', $request->user()->id, 'success');
        return response()->json(['success' => true, 'data' => ['revoked' => true, 'id' => $id], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function contexts(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['contexts' => $this->contextList($request->user())], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function family(Request $request): JsonResponse
    {
        $context = $this->activeContext($request);
        if (! $context) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $account = $this->account($request);
        $patientIds = $context['patient_ids'];
        $relations = DB::table('patient_relationships as r')->join('patients as p', 'p.id', '=', 'r.related_patient_id')->leftJoin('patient_names as n', function ($join): void { $join->on('n.patient_id', '=', 'p.id')->where('n.is_current', true); })->whereIn('r.patient_id', $patientIds)->where('r.status', 'active')->where(function ($query): void { $query->whereNull('r.ends_on')->orWhere('r.ends_on', '>=', now()->toDateString()); })->get(['r.patient_id as source_patient_id', 'r.related_patient_id as patient_id', 'r.relationship_type', 'r.status', 'r.starts_on', 'r.ends_on', 'p.status as patient_status', 'n.preferred_name', 'n.english_full_name', 'n.myanmar_full_name']);
        $guardians = DB::table('patient_guardians')->where(function ($query) use ($patientIds, $request): void { $query->whereIn('patient_id', $patientIds)->orWhere('guardian_user_id', $request->user()->getAuthIdentifier())->orWhereIn('guardian_patient_id', $patientIds); })->where('verification_status', 'verified')->where(function ($query): void { $query->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString()); })->get(['id', 'patient_id', 'guardian_user_id', 'guardian_patient_id', 'relationship_type', 'legal_authority', 'verification_status', 'access_scope', 'starts_on', 'ends_on', 'approved_at']);
        $relatedIds = $relations->pluck('patient_id')->merge($guardians->pluck('patient_id'))->unique()->values();
        $linkedIds = DB::table('patient_account_links')->whereIn('patient_id', $relatedIds->all())->where('verification_status', 'verified')->where('is_active', true)->pluck('patient_id')->map(fn ($id) => (string) $id)->all();
        $members = $relations->map(fn ($row): array => ['patient_id' => (string) $row->patient_id, 'source_patient_id' => (string) $row->source_patient_id, 'name' => $row->preferred_name ?: $row->english_full_name ?: $row->myanmar_full_name ?: 'Authorized family member', 'relationship' => $row->relationship_type, 'relationship_status' => $row->status, 'patient_status' => $row->patient_status, 'account_link_status' => in_array((string) $row->patient_id, $linkedIds, true) ? 'linked' : 'not_linked', 'starts_on' => $row->starts_on, 'ends_on' => $row->ends_on, 'permissions' => ['profile' => false, 'appointments' => false, 'medical_records' => false, 'prescriptions' => false, 'results' => false, 'billing' => false, 'source' => 'No delegate grant was returned for this relationship.']])->values();
        $guardianRows = $guardians->map(fn ($row): array => ['id' => (string) $row->id, 'patient_id' => (string) $row->patient_id, 'relationship' => $row->relationship_type, 'legal_authority' => $row->legal_authority, 'verification_status' => $row->verification_status, 'access_scope' => is_string($row->access_scope) ? json_decode($row->access_scope, true) : $row->access_scope, 'starts_on' => $row->starts_on, 'ends_on' => $row->ends_on, 'approved_at' => $row->approved_at]);
        $grants = DB::table('patient_delegate_access_grants as g')->join('patient_account_links as l', 'l.id', '=', 'g.patient_link_id')->where('g.delegate_account_id', $account->id)->where('g.status', 'active')->whereNull('g.revoked_at')->where(function ($query): void { $query->whereNull('g.starts_at')->orWhere('g.starts_at', '<=', now()); })->where(function ($query): void { $query->whereNull('g.ends_at')->orWhere('g.ends_at', '>=', now()); })->get(['g.id', 'l.patient_id', 'g.scope', 'g.status', 'g.starts_at', 'g.ends_at']);
        $invitations = DB::table('patient_delegate_invitations')->where('portal_account_id', $account->id)->where('status', 'pending')->where('expires_at', '>', now())->get(['id', 'invitee_reference', 'relationship', 'status', 'expires_at', 'created_at']);
        $history = DB::table('patient_portal_access_events')->where('portal_account_id', $account->id)->whereIn('action', ['family.linked', 'family.unlinked', 'family.permissions.updated', 'delegate.invited', 'delegate.accepted', 'delegate.revoked'])->orderByDesc('created_at')->limit(50)->get(['action', 'resource_type', 'created_at']);
        return response()->json(['success' => true, 'data' => ['members' => $members, 'guardian_relationships' => $guardianRows, 'delegate_grants' => $grants->map(fn ($grant): array => ['id' => (string) $grant->id, 'patient_id' => (string) $grant->patient_id, 'permissions' => is_string($grant->scope) ? json_decode($grant->scope, true) : $grant->scope, 'status' => $grant->status, 'starts_at' => $grant->starts_at, 'ends_at' => $grant->ends_at])->values(), 'pending_invitations' => $invitations, 'history' => $history, 'capabilities' => ['add_link' => false, 'accept_decline' => false, 'permission_update' => false, 'revoke_unlink' => false, 'reason' => 'Family linking and delegate workflow is not configured for patient portal changes. No relationship or permission record can be changed here.']], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function hospitalContexts(Request $request): JsonResponse
    {
        $context = $this->activeContext($request);
        if (! $context) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);

        $appointments = DB::table('appointments')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->whereNotNull('hospital_id')->pluck('hospital_id');
        $admissions = DB::table('inpatient_encounters')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->whereNotNull('hospital_id')->pluck('hospital_id');
        $hospitalIds = $appointments->merge($admissions)->unique()->values();
        $hospitals = DB::table('hospitals')->where('tenant_id', $context['tenant_id'])->whereIn('id', $hospitalIds->all())->get(['id', 'name', 'status']);

        return response()->json(['success' => true, 'data' => [
            'state' => $hospitals->isEmpty() ? 'empty' : 'available',
            'contexts' => $hospitals->map(fn ($hospital) => ['hospital_id' => (string) $hospital->id, 'name' => $hospital->name, 'status' => $hospital->status, 'tenant_id' => $context['tenant_id']])->values(),
        ], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function profileSummary(Request $request): JsonResponse
    {
        $context = $this->activeContext($request);
        if (! $context) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);

        $patients = DB::table('patients as p')->leftJoin('patient_names as n', function ($join): void {
            $join->on('n.patient_id', '=', 'p.id')->where('n.is_current', true);
        })->whereIn('p.id', $context['patient_ids'])->get(['p.id', 'p.canonical_mrn', 'p.status', 'n.preferred_name', 'n.english_full_name', 'n.myanmar_full_name']);

        $demographics = DB::table('patient_demographics')->whereIn('patient_id', $context['patient_ids'])->get(['patient_id', 'date_of_birth', 'birth_date_precision', 'sex_at_birth', 'gender_identity', 'nationality'])->keyBy('patient_id');
        $contacts = DB::table('patient_contacts')->whereIn('patient_id', $context['patient_ids'])->whereIn('verification_status', ['verified', 'confirmed'])->orderByDesc('is_primary')->get(['patient_id', 'contact_type', 'value_original', 'verification_status', 'is_primary'])->groupBy('patient_id');
        $addresses = DB::table('patient_addresses')->whereIn('patient_id', $context['patient_ids'])->where('is_current', true)->orderByDesc('created_at')->get(['patient_id', 'address_type', 'country', 'region', 'district', 'township', 'ward_or_village', 'address_line', 'postal_code'])->groupBy('patient_id');
        $emergencyContacts = DB::table('patient_emergency_contacts')->whereIn('patient_id', $context['patient_ids'])->orderBy('priority')->get(['patient_id', 'name', 'relationship', 'phone', 'alternative_phone', 'preferred_language', 'priority'])->groupBy('patient_id');
        $guardians = DB::table('patient_guardians')->whereIn('patient_id', $context['patient_ids'])->where('verification_status', 'verified')->get(['patient_id', 'relationship_type', 'legal_authority', 'verification_status', 'access_scope', 'starts_on', 'ends_on'])->groupBy('patient_id');
        $profiles = $patients->map(function ($patient) use ($demographics, $contacts, $addresses, $emergencyContacts, $guardians): array {
            $id = (string) $patient->id;
            return ['id' => $id, 'mrn' => $patient->canonical_mrn, 'status' => $patient->status, 'name' => ['preferred' => $patient->preferred_name, 'english' => $patient->english_full_name, 'myanmar' => $patient->myanmar_full_name], 'demographics' => $demographics->get($id), 'verified_contacts' => $contacts->get($id, collect())->values(), 'addresses' => $addresses->get($id, collect())->values(), 'emergency_contacts' => $emergencyContacts->get($id, collect())->values(), 'verified_guardian_relationships' => $guardians->get($id, collect())->values(), 'photo' => ['available' => false, 'reason' => 'Secure patient photo delivery is not configured for the portal.']];
        })->values();

        return response()->json(['success' => true, 'data' => [
            'user' => $this->userResource($request->user()),
            'patients' => $patients,
            'profiles' => $profiles,
            'context' => $context,
        ], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function digitalId(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);

        $cards = DB::table('patient_digital_card_issuances as cards')->join('patient_account_links as links', 'links.id', '=', 'cards.patient_link_id')->where('cards.tenant_id', $account->tenant_id)->where('cards.portal_account_id', $account->id)->where('links.portal_account_id', $account->id)->where('links.verification_status', 'verified')->where('links.is_active', true)->whereNull('cards.revoked_at')->orderByDesc('cards.issued_at')->get(['cards.id', 'cards.patient_link_id', 'cards.card_reference', 'cards.issued_at']);
        return response()->json(['success' => true, 'data' => [
            'state' => $cards->isEmpty() ? 'not_enabled' : 'available',
            'digital_id' => $cards->isEmpty() ? null : ['issuances' => $cards],
            'reason' => $cards->isEmpty() ? 'DIGITAL_ID_NOT_ISSUED_BY_HOSPITAL' : null,
        ], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function dashboardPreferences(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);

        $row = DB::table('patient_dashboard_preferences')->where('portal_account_id', $account->id)->first();
        return response()->json(['success' => true, 'data' => ['preferences' => $row ?: $this->defaultDashboardPreferences($account)], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function updateDashboardPreferences(Request $request): JsonResponse
    {
        $account = $this->account($request);
        $context = $this->activeContext($request);
        if (! $account || ! $context) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $data = $request->validate([
            'section_order' => ['sometimes', 'array', 'max:32'],
            'section_order.*' => ['string', 'max:64'],
            'quick_actions' => ['sometimes', 'array', 'max:16'],
            'quick_actions.*' => ['string', 'max:64'],
            'density' => ['sometimes', 'in:comfortable,compact'],
        ]);
        $values = [
            'tenant_id' => $context['tenant_id'],
            'section_order' => json_encode($data['section_order'] ?? []),
            'quick_actions' => json_encode($data['quick_actions'] ?? []),
            'density' => $data['density'] ?? 'comfortable',
            'selected_context' => json_encode(['tenant_id' => $context['tenant_id']]),
            'updated_at' => now(),
        ];
        DB::table('patient_dashboard_preferences')->updateOrInsert(['portal_account_id' => $account->id], $values);
        return $this->dashboardPreferences($request);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $context = $this->activeContext($request);
        if (! $context) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $tenant = $context['tenant_id'];
        $patientIds = $context['patient_ids'];
        $count = static fn (string $table, string $column = 'patient_id'): int => (int) DB::table($table)->where('tenant_id', $tenant)->whereIn($column, $patientIds)->count();
        $account = $this->account($request);
        $sections = [
            'profile' => $this->dashboardSection(fn () => DB::table('patient_names')->whereIn('patient_id', $patientIds)->where('is_current', true)->get(['patient_id', 'preferred_name', 'english_full_name', 'myanmar_full_name'])),
            'appointments' => $this->dashboardSection(fn () => DB::table('appointments')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereIn('status', ['requested', 'confirmed', 'checked_in', 'waiting', 'called'])->orderBy('starts_at')->limit(5)->get(['id', 'appointment_reference', 'starts_at', 'ends_at', 'status', 'hospital_id', 'branch_id', 'practitioner_id'])),
            'opd_queue' => $this->dashboardSection(fn () => DB::table('queue_entries as qe')->join('queue_definitions as q', 'q.id', '=', 'qe.queue_id')->leftJoin('hospitals as h', 'h.id', '=', 'q.hospital_id')->leftJoin('departments as d', 'd.id', '=', 'q.department_id')->where('q.tenant_id', $tenant)->whereIn('qe.patient_id', $patientIds)->whereIn('qe.status', ['waiting', 'called', 'recalled', 'deferred'])->orderByDesc('qe.issued_at')->limit(3)->get(['qe.id', 'qe.token_display', 'qe.status', 'qe.issued_at', 'q.hospital_id', 'h.name as hospital_name', 'q.department_id', 'd.name as department_name'])),
            'medical_records' => $this->dashboardSection(fn () => ['released_count' => (int) DB::table('clinical_record_releases')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->where('release_status', 'released')->whereNotNull('released_at')->count()]),
            'prescriptions' => $this->dashboardSection(fn () => ['active_count' => (int) DB::table('prescriptions')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('signed_at')->whereNull('cancelled_at')->whereNotIn('status', ['draft', 'cancelled', 'discontinued'])->count()]),
            'medication_reminders' => $this->dashboardSection(fn () => $account ? DB::table('patient_medication_reminders')->where('tenant_id', $tenant)->where('portal_account_id', $account->id)->where('status', 'active')->orderBy('created_at')->limit(5)->get(['id', 'medication_reference', 'schedule', 'status']) : []),
            'laboratory' => $this->dashboardSection(fn () => ['released_count' => (int) DB::table('laboratory_diagnostic_reports')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('released_at')->count()]),
            'radiology' => $this->dashboardSection(fn () => ['released_count' => (int) DB::table('radiology_reports')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('released_at')->count()]),
            'admission' => $this->dashboardSection(fn () => DB::table('inpatient_encounters')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotIn('status', ['cancelled', 'discharged'])->orderByDesc('admitted_at')->limit(1)->get(['id', 'admission_number', 'hospital_id', 'branch_id', 'status', 'admitted_at'])),
            'billing' => $this->dashboardSection(fn () => $this->billingSummary($tenant, $patientIds)),
            'payments' => $this->dashboardSection(fn () => $this->paymentSummary($tenant, $patientIds)),
            'notifications' => $this->dashboardSection(fn () => $account ? ['unread_count' => (int) DB::table('notification_recipients')->where('tenant_id', $tenant)->where('patient_account_id', $account->id)->where('status', 'unread')->whereNull('archived_at')->count()] : []),
            'quick_actions' => $this->dashboardSection(fn () => ['routes' => ['/appointments', '/queue-status', '/medical-history', '/prescriptions', '/notifications']]),
        ];

        return response()->json(['success' => true, 'data' => [
            'context' => ['tenant_id' => $tenant, 'patient_ids' => $patientIds],
            'appointments' => $count('appointments'),
            'prescriptions' => (int) DB::table('prescriptions')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('signed_at')->whereNull('cancelled_at')->count(),
            'laboratory_results' => (int) DB::table('laboratory_diagnostic_reports')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('released_at')->count(),
            'radiology_reports' => (int) DB::table('radiology_reports')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('released_at')->count(),
            'server_timestamp' => now()->toISOString(),
            'sections' => $sections,
        ], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function devices(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $rows = DB::table('patient_portal_devices')->where('portal_account_id', $account->id)->whereNull('revoked_at')->orderByDesc('last_seen_at')->get(['id', 'device_reference', 'platform', 'last_seen_at', 'created_at']);
        return response()->json(['success' => true, 'data' => ['devices' => $rows], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $data = $request->validate(['device_reference' => 'required|string|max:180', 'platform' => 'required|string|in:android,ios,web', 'name' => 'nullable|string|max:120']);
        $existing = DB::table('patient_portal_devices')->where('portal_account_id', $account->id)->where('device_reference', $data['device_reference'])->first();
        $values = ['platform' => $data['platform'], 'last_seen_at' => now(), 'revoked_at' => null];
        if ($existing) DB::table('patient_portal_devices')->where('id', $existing->id)->update($values);
        else DB::table('patient_portal_devices')->insert($values + ['id' => (string) Str::uuid(), 'tenant_id' => $account->tenant_id, 'portal_account_id' => $account->id, 'device_reference' => $data['device_reference'], 'created_at' => now()]);
        $device = DB::table('patient_portal_devices')->where('portal_account_id', $account->id)->where('device_reference', $data['device_reference'])->first(['id', 'device_reference', 'platform', 'last_seen_at', 'created_at']);
        return response()->json(['success' => true, 'data' => ['device' => $device], 'meta' => ['request_id' => $request->header('X-Request-ID')]], $existing ? 200 : 201);
    }

    public function revokeDevice(Request $request, string $id): JsonResponse
    {
        $account = $this->account($request);
        $changed = $account ? DB::table('patient_portal_devices')->where('id', $id)->where('portal_account_id', $account->id)->whereNull('revoked_at')->update(['revoked_at' => now()]) : 0;
        if (! $changed) return $this->error('Device was not found in this patient account.', 'NOT_FOUND', 404, $request);
        $request->user()->tokens()->where('name', 'medicore-patient-mobile:'.$id)->delete();
        $this->securityEvent($request, 'mobile.device.revoked', $request->user()->id, 'success');
        return response()->json(['success' => true, 'message' => 'Device revoked', 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function identity(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error('A patient portal account is required.', 'IDENTITY_REQUIRED', 403, $request);
        $requests = DB::table('patient_identity_verification_requests')->where('portal_account_id', $account->id)->orderByDesc('submitted_at')->get(['id', 'status', 'method', 'submitted_at', 'reviewed_at', 'decision_reason']);
        return response()->json(['success' => true, 'data' => ['account_status' => $account->status, 'requests' => $requests], 'meta' => ['request_id' => $request->header('X-Request-ID')] ]);
    }

    public function createIdentityRequest(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error('A patient portal account is required.', 'IDENTITY_REQUIRED', 403, $request);
        $data = $request->validate(['method' => 'required|string|in:hospital_assisted,document_review,contact_plus_evidence']);
        $pending = DB::table('patient_identity_verification_requests')->where('portal_account_id', $account->id)->whereIn('status', ['pending', 'submitted', 'under_review'])->exists();
        if ($pending) return $this->error('An identity verification request is already in progress.', 'VERIFICATION_PENDING', 409, $request);
        $id = (string) Str::uuid();
        DB::table('patient_identity_verification_requests')->insert(['id' => $id, 'tenant_id' => $account->tenant_id, 'portal_account_id' => $account->id, 'status' => 'pending', 'method' => $data['method'], 'submitted_at' => now()]);
        $this->securityEvent($request, 'mobile.identity.requested', $request->user()->id, 'pending');
        return response()->json(['success' => true, 'message' => 'Identity verification request submitted for authorized review.', 'data' => ['id' => $id, 'status' => 'pending'], 'meta' => ['request_id' => $request->header('X-Request-ID')]], 202);
    }

    public function identityRequest(Request $request, string $id): JsonResponse
    {
        $account = $this->account($request);
        $row = $account ? DB::table('patient_identity_verification_requests')->where('id', $id)->where('portal_account_id', $account->id)->first(['id', 'status', 'method', 'submitted_at', 'reviewed_at', 'decision_reason']) : null;
        if (! $row) return $this->error('Identity verification request was not found.', 'NOT_FOUND', 404, $request);
        return response()->json(['success' => true, 'data' => ['request' => $row], 'meta' => ['request_id' => $request->header('X-Request-ID')] ]);
    }

    public function verificationUnavailable(Request $request): JsonResponse
    {
        return $this->error('Contact verification delivery is not configured in this environment. No OTP was generated or delivered.', 'SERVICE_UNAVAILABLE', 503, $request);
    }

    public function notificationCapabilities(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['web_push' => ['supported' => true, 'configured' => false], 'native_push' => ['supported' => true, 'configured' => false], 'reason' => 'A push provider is not configured in this environment. No delivery is claimed.'], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function pushUnavailable(Request $request): JsonResponse
    {
        return $this->error('Push delivery is not configured in this environment. The subscription was not stored or delivered.', 'PUSH_PROVIDER_NOT_CONFIGURED', 503, $request);
    }

    private function account(Request $request): ?object
    {
        return DB::table('patient_portal_accounts')->where('user_id', $request->user()->getAuthIdentifier())->where('status', 'active')->first();
    }

    private function dashboardSection(callable $loader): array
    {
        try {
            $data = $loader();
            $empty = $data === null || $data === [] || ($data instanceof \Illuminate\Support\Collection && $data->isEmpty());
            if (is_array($data)) $empty = $empty || $this->dashboardDataIsEmpty($data);
            $state = $empty ? 'empty' : 'available';
            if (is_array($data) && (($data['available'] ?? true) === false)) $state = 'not_authorized';
            return ['state' => $state, 'updated_at' => now()->toISOString(), 'data' => $data];
        } catch (\Throwable) {
            return ['state' => 'temporarily_unavailable', 'updated_at' => now()->toISOString(), 'data' => null];
        }
    }

    private function dashboardDataIsEmpty(array $data): bool
    {
        foreach ($data as $key => $value) {
            if (in_array($key, ['available', 'financial_state'], true)) continue;
            if ($value instanceof \Illuminate\Support\Collection) {
                if ($value->isNotEmpty()) return false;
                continue;
            }
            if (is_numeric($value)) {
                if ((float) $value > 0) return false;
                continue;
            }
            if (is_array($value)) {
                if ($value !== []) return false;
                continue;
            }
            if ($value !== null && $value !== '') return false;
        }
        return true;
    }

    private function defaultDashboardPreferences(object $account): array
    {
        return [
            'tenant_id' => (string) $account->tenant_id,
            'portal_account_id' => (string) $account->id,
            'section_order' => [],
            'quick_actions' => [],
            'density' => 'comfortable',
            'selected_context' => ['tenant_id' => (string) $account->tenant_id],
            'updated_at' => null,
        ];
    }

    private function billingSummary(string $tenant, array $patientIds): array
    {
        $accounts = DB::table('patient_billing_accounts')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->pluck('id');
        if ($accounts->isEmpty()) return ['available' => false, 'reason' => 'NO_AUTHORIZED_BILLING_ACCOUNT'];
        $invoices = DB::table('patient_invoices')->where('tenant_id', $tenant)->whereIn('account_id', $accounts->all())->whereNotIn('status', ['draft', 'voided'])->get(['total_amount', 'currency', 'status']);
        return ['available' => true, 'invoice_count' => $invoices->count(), 'posted_totals' => $invoices->groupBy('currency')->map(fn ($rows) => (string) $rows->sum('total_amount'))->all(), 'financial_state' => 'canonical_posted_records_only'];
    }

    private function paymentSummary(string $tenant, array $patientIds): array
    {
        $accounts = DB::table('patient_billing_accounts')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->pluck('id');
        if ($accounts->isEmpty()) return ['available' => false, 'reason' => 'NO_AUTHORIZED_BILLING_ACCOUNT'];
        $payments = DB::table('payment_transactions')->where('tenant_id', $tenant)->whereIn('account_id', $accounts->all())->where('status', 'verified')->orderByDesc('verified_at')->limit(5)->get(['id', 'payment_reference', 'amount', 'currency', 'status', 'verified_at']);
        return ['available' => true, 'recent' => $payments];
    }

    private function upsertDevice(object $account, array $data): object
    {
        $existing = DB::table('patient_portal_devices')->where('portal_account_id', $account->id)->where('device_reference', $data['device_reference'])->first();
        $values = ['platform' => $data['platform'], 'last_seen_at' => now(), 'revoked_at' => null];
        if ($existing) DB::table('patient_portal_devices')->where('id', $existing->id)->update($values);
        else DB::table('patient_portal_devices')->insert($values + ['id' => (string) Str::uuid(), 'tenant_id' => $account->tenant_id, 'portal_account_id' => $account->id, 'device_reference' => $data['device_reference'], 'created_at' => now()]);
        return DB::table('patient_portal_devices')->where('portal_account_id', $account->id)->where('device_reference', $data['device_reference'])->first();
    }

    private function verifiedLinks(object $account): \Illuminate\Support\Collection
    {
        return DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('tenant_id', $account->tenant_id)->where('verification_status', 'verified')->where('is_active', true)->get(['tenant_id', 'patient_id']);
    }

    private function activeContext(Request $request): ?array
    {
        $account = $this->account($request);
        if (! $account) return null;
        $links = $this->verifiedLinks($account);
        if ($links->isEmpty()) return null;
        $tenant = (string) ($request->header('X-Tenant-ID') ?: $links->first()->tenant_id);
        $links = $links->where('tenant_id', $tenant);
        return $links->isEmpty() ? null : ['tenant_id' => $tenant, 'patient_ids' => $links->pluck('patient_id')->map(fn ($id) => (string) $id)->values()->all()];
    }

    private function contextList(User $user): array
    {
        $account = DB::table('patient_portal_accounts')->where('user_id', $user->id)->where('status', 'active')->first();
        if (! $account) return [];
        $links = $this->verifiedLinks($account);
        return $links->map(fn ($link) => ['tenant_id' => (string) $link->tenant_id, 'patient_id' => (string) $link->patient_id])->values()->all();
    }

    private function userResource(User $user): array
    {
        return ['id' => (string) $user->id, 'name' => $user->name, 'email' => $user->email, 'status' => $user->status, 'is_active' => (bool) $user->is_active];
    }

    private function mfaData(string $userId): array
    {
        $settings = DB::table('user_mfa_settings')->where('user_id', $userId)->first(['confirmed_at', 'disabled_at', 'enforcement_required']);
        return ['enabled' => (bool) ($settings?->confirmed_at && ! $settings?->disabled_at), 'required' => (bool) ($settings?->enforcement_required ?? false)];
    }

    private function securityEvent(Request $request, string $type, ?string $userId, string $outcome): void
    {
        try { DB::table('security_events')->insert(['event_type' => $type, 'actor_id' => $userId, 'subject_user_id' => $userId, 'outcome' => $outcome, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['ip' => $request->ip(), 'channel' => 'mobile']), 'created_at' => now()]); } catch (\Throwable) {}
    }

    private function error(string $message, string $code, int $status, Request $request, array $data = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status);
    }
}
