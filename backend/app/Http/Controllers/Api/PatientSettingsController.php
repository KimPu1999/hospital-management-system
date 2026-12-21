<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Account-scoped settings and privacy boundary for the first-party patient portal. */
final class PatientSettingsController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function summary(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $user = $request->user();
        $context = $this->context($account);
        $preferences = DB::table('patient_portal_preferences')->where('portal_account_id', $account->id)->first();
        $mfa = DB::table('user_mfa_settings')->where('user_id', $user->id)->first(['method', 'confirmed_at', 'disabled_at', 'enforcement_required']);
        $sessions = DB::table('sessions')->where('user_id', $user->id)->whereNull('revoked_at')->where('expires_at', '>', now())->count();
        $devices = DB::table('user_devices')->where('user_id', $user->id)->whereNull('revoked_at')->count();
        $links = DB::table('patient_account_links')->where('portal_account_id', $account->id)->get(['patient_id', 'verification_status', 'is_active', 'verified_at']);
        if ($links->isEmpty()) {
            $links = DB::table('patient_portal_links')->where('user_id', $user->id)->where('tenant_id', $account->tenant_id)->whereNull('revoked_at')->get(['patient_id', 'status as verification_status', DB::raw('true as is_active'), 'verified_at']);
        }
        $contacts = $context ? DB::table('patient_contacts')->whereIn('patient_id', $context['patient_ids'])->whereIn('verification_status', ['verified', 'confirmed'])->get(['contact_type', 'value_original', 'verification_status', 'is_primary']) : collect();
        $sharing = $context ? DB::table('patient_health_sharing_grants')->where('tenant_id', $account->tenant_id)->where('portal_account_id', $account->id)->whereIn('patient_id', $context['patient_ids'])->whereNull('revoked_at')->where(function ($q): void { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })->count() : 0;
        $consents = $context ? DB::table('patient_consents')->whereIn('patient_id', $context['patient_ids'])->where('decision', 'granted')->whereNull('withdrawn_at')->count() : 0;

        return $this->ok($request, [
            'account' => ['id' => (string) $account->id, 'status' => $account->status, 'created_at' => $account->created_at],
            'identity' => ['portal_account' => 'active', 'patient_link' => $links->map(fn ($link) => ['patient_id' => (string) $link->patient_id, 'verification_status' => $link->verification_status, 'is_active' => (bool) $link->is_active, 'verified_at' => $link->verified_at])->values(), 'clinical_records' => 'available only when released by the authorized hospital service'],
            'user' => ['id' => (string) $user->id, 'display_name' => $user->name, 'email' => ['masked' => $this->maskEmail($user->email), 'verified' => $user->email_verified_at !== null], 'created_at' => $user->created_at],
            'verified_contacts' => $contacts->map(fn ($contact) => ['type' => $contact->contact_type, 'masked' => $this->maskContact($contact->value_original, $contact->contact_type), 'status' => $contact->verification_status, 'primary' => (bool) $contact->is_primary])->values(),
            'preferences' => $preferences ?: ['locale' => $account->preferred_locale, 'timezone' => 'Asia/Yangon', 'theme' => $account->theme, 'date_format' => 'YYYY-MM-DD', 'time_format' => '24h', 'text_size' => 'default', 'reduced_motion' => false, 'high_contrast' => false, 'comfortable_spacing' => false, 'notification_settings' => (object) []],
            'security' => ['mfa' => ['supported' => true, 'enabled' => (bool) ($mfa?->confirmed_at && ! $mfa?->disabled_at), 'method' => $mfa?->method, 'required' => (bool) ($mfa?->enforcement_required ?? false)], 'active_sessions' => $sessions, 'trusted_devices' => $devices, 'contact_change' => ['email' => 'verification_delivery_not_configured', 'phone' => 'verification_delivery_not_configured']],
            'privacy' => ['active_sharing_grants' => $sharing, 'active_consents' => $consents, 'guardian_access' => $context ? DB::table('patient_guardians')->whereIn('patient_id', $context['patient_ids'])->where('verification_status', 'verified')->count() : 0, 'access_history' => 'patient-visible portal events only'],
        ]);
    }

    public function preferences(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $row = DB::table('patient_portal_preferences')->where('portal_account_id', $account->id)->first();
        return $this->ok($request, ['preferences' => $row ?: ['locale' => $account->preferred_locale, 'timezone' => 'Asia/Yangon', 'theme' => $account->theme, 'date_format' => 'YYYY-MM-DD', 'time_format' => '24h', 'text_size' => 'default', 'reduced_motion' => false, 'high_contrast' => false, 'comfortable_spacing' => false, 'notification_settings' => (object) []]]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate([
            'locale' => ['sometimes', 'in:en,my'], 'timezone' => ['sometimes', 'string', 'max:64'], 'theme' => ['sometimes', 'in:system,light,dark'],
            'date_format' => ['sometimes', 'in:YYYY-MM-DD,DD-MM-YYYY,MM/DD/YYYY'], 'time_format' => ['sometimes', 'in:12h,24h'],
            'text_size' => ['sometimes', 'in:default,large,extra_large'], 'reduced_motion' => ['sometimes', 'boolean'], 'high_contrast' => ['sometimes', 'boolean'], 'comfortable_spacing' => ['sometimes', 'boolean'], 'notification_settings' => ['sometimes', 'array'],
        ]);
        DB::transaction(function () use ($account, $data, $request): void {
            DB::table('patient_portal_preferences')->updateOrInsert(['portal_account_id' => $account->id], $data + ['tenant_id' => $account->tenant_id, 'updated_at' => now()]);
            DB::table('patient_portal_accounts')->where('id', $account->id)->update(array_filter(['preferred_locale' => $data['locale'] ?? null, 'theme' => $data['theme'] ?? null, 'updated_at' => now()], fn ($value) => $value !== null));
            $this->audit($request, $account, 'account.preferences.updated', 'patient_portal_preferences', (string) $account->id);
        });
        return $this->preferences($request);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $account = $this->account($request);
        if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['current_password' => 'required|string', 'password' => 'required|string|min:12|max:128|confirmed']);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) return $this->error($request, 'The current password is incorrect.', 'CURRENT_PASSWORD_INVALID', 422);
        $oldHash = hash('sha256', $request->session()->getId());
        DB::transaction(function () use ($user, $data, $oldHash, $request, $account): void {
            $user->forceFill(['password' => Hash::make($data['password'])])->save();
            DB::table('sessions')->where('user_id', $user->id)->whereNull('revoked_at')->where('session_hash', '<>', $oldHash)->update(['revoked_at' => now()]);
            $request->session()->regenerate();
            DB::table('sessions')->where('session_hash', $oldHash)->update(['session_hash' => hash('sha256', $request->session()->getId()), 'last_active_at' => now(), 'expires_at' => now()->addMinutes((int) config('session.lifetime', 120))]);
            $this->securityEvent($request, $user->id, $account->tenant_id, 'password.changed', 'success');
            $this->audit($request, $account, 'security.password.changed', 'user', (string) $user->id);
        });
        return $this->ok($request, ['changed' => true, 'sessions' => 'other_active_sessions_revoked']);
    }

    public function sessions(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $current = hash('sha256', $request->session()->getId());
        $rows = DB::table('sessions')->where('user_id', $request->user()->id)->whereNull('revoked_at')->where('expires_at', '>', now())->orderByDesc('last_active_at')->get(['id', 'session_hash', 'ip_address', 'user_agent', 'last_active_at', 'expires_at', 'created_at']);
        return $this->ok($request, ['sessions' => $rows->map(fn ($row) => ['reference' => (string) $row->id, 'current' => hash_equals((string) $row->session_hash, $current), 'ip_address' => $row->ip_address, 'user_agent' => $this->safeUserAgent($row->user_agent), 'last_active_at' => $row->last_active_at, 'expires_at' => $row->expires_at, 'created_at' => $row->created_at])->values()]);
    }

    public function revokeSession(Request $request, string $reference): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $row = DB::table('sessions')->where('id', $reference)->where('user_id', $request->user()->id)->whereNull('revoked_at')->first(['session_hash']);
        if (! $row) return $this->error($request, 'Session not found or already revoked.', 'NOT_FOUND', 404);
        DB::table('sessions')->where('id', $reference)->update(['revoked_at' => now()]);
        $this->securityEvent($request, $request->user()->id, $account->tenant_id, 'session.revoked', 'success');
        return $this->ok($request, ['revoked' => true, 'reference' => $reference]);
    }

    public function revokeOthers(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $current = hash('sha256', $request->session()->getId());
        $changed = DB::table('sessions')->where('user_id', $request->user()->id)->whereNull('revoked_at')->where('session_hash', '<>', $current)->update(['revoked_at' => now()]);
        $this->securityEvent($request, $request->user()->id, $account->tenant_id, 'sessions.others_revoked', 'success');
        return $this->ok($request, ['revoked_count' => $changed]);
    }

    public function devices(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $rows = DB::table('user_devices')->where('user_id', $request->user()->id)->orderByDesc('last_seen_at')->get(['id', 'name', 'platform', 'last_seen_at', 'revoked_at', 'created_at']);
        return $this->ok($request, ['devices' => $rows->map(fn ($row) => ['id' => (string) $row->id, 'name' => $row->name, 'platform' => $row->platform, 'status' => $row->revoked_at ? 'revoked' : 'active', 'last_seen_at' => $row->last_seen_at, 'created_at' => $row->created_at])->values()]);
    }

    public function revokeDevice(Request $request, string $id): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $changed = DB::table('user_devices')->where('id', $id)->where('user_id', $request->user()->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        if (! $changed) return $this->error($request, 'Device not found or already revoked.', 'NOT_FOUND', 404);
        $this->securityEvent($request, $request->user()->id, $account->tenant_id, 'device.revoked', 'success');
        return $this->ok($request, ['revoked' => true, 'id' => $id]);
    }

    public function activity(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $events = DB::table('security_events')->where('subject_user_id', $request->user()->id)->whereIn('event_type', ['login.success', 'login.failure', 'logout', 'password.changed', 'password.reset', 'session.revoked', 'sessions.others_revoked', 'device.revoked'])->orderByDesc('created_at')->limit(50)->get(['event_type', 'outcome', 'created_at']);
        return $this->ok($request, ['events' => $events]);
    }

    public function privacySummary(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $context = $this->context($account); $patientIds = $context['patient_ids'] ?? [];
        $grants = DB::table('patient_health_sharing_grants as g')->leftJoin('practitioners as p', 'p.id', '=', 'g.practitioner_id')->where('g.tenant_id', $account->tenant_id)->where('g.portal_account_id', $account->id)->whereIn('g.patient_id', $patientIds)->orderByDesc('g.created_at')->get(['g.id', 'g.patient_id', 'g.scope', 'g.status', 'g.starts_at', 'g.expires_at', 'g.revoked_at', 'p.english_full_name', 'p.myanmar_full_name']);
        $consents = DB::table('patient_consents as c')->join('consent_types as t', 't.id', '=', 'c.consent_type_id')->whereIn('c.patient_id', $patientIds)->orderByDesc('c.effective_at')->limit(100)->get(['c.id', 'c.patient_id', 't.code', 't.name', 'c.decision', 'c.effective_at', 'c.expires_at', 'c.withdrawn_at', 'c.capture_method']);
        $guardians = DB::table('patient_guardians')->whereIn('patient_id', $patientIds)->orderByDesc('approved_at')->get(['id', 'patient_id', 'relationship_type', 'legal_authority', 'verification_status', 'access_scope', 'starts_on', 'ends_on', 'approved_at']);
        return $this->ok($request, ['sharing_grants' => $grants, 'consents' => $consents, 'guardians' => $guardians, 'controls' => ['withdrawal' => 'Canonical consent withdrawal requires the configured consent service; no historical consent was changed.', 'guardian_editing' => 'Legal authority changes require hospital verification.']]);
    }

    public function accessHistory(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $rows = DB::table('patient_portal_access_events')->where('portal_account_id', $account->id)->orderByDesc('created_at')->limit(100)->get(['action', 'resource_type', 'created_at']);
        return $this->ok($request, ['events' => $rows, 'scope' => 'patient-visible portal access events only; this is not the complete internal audit log']);
    }

    public function requests(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $rows = DB::table('privacy_requests')->where('portal_account_id', $account->id)->orderByDesc('requested_at')->limit(100)->get(['id', 'request_type', 'status', 'scope', 'reason', 'requested_at', 'reviewed_at', 'outcome']);
        return $this->ok($request, ['requests' => $rows]);
    }

    public function createRequest(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        if ($request->route('request_type')) $request->merge(['request_type' => $request->route('request_type')]);
        $data = $request->validate(['request_type' => 'required|in:personal_data_access,personal_data_export,data_correction,consent_review,account_deactivation,account_deletion,personal_data_deletion,privacy_inquiry', 'scope' => 'sometimes|array', 'reason' => 'nullable|string|max:2000', 'current_password' => 'required|string']);
        if (! Hash::check($data['current_password'], $request->user()->password)) return $this->error($request, 'The current password is incorrect.', 'CURRENT_PASSWORD_INVALID', 422);
        $id = (string) Str::uuid();
        DB::transaction(function () use ($account, $request, $data, $id): void {
            DB::table('privacy_requests')->insert(['id' => $id, 'tenant_id' => $account->tenant_id, 'requester_user_id' => $request->user()->id, 'portal_account_id' => $account->id, 'patient_reference' => $this->context($account)['patient_ids'][0] ?? null, 'request_type' => $data['request_type'], 'status' => 'submitted', 'scope' => json_encode($data['scope'] ?? []), 'reason' => $data['reason'] ?? null, 'requested_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
            $this->securityEvent($request, $request->user()->id, $account->tenant_id, 'privacy.request.submitted', 'success');
        });
        return $this->ok($request, ['request_reference' => $id, 'status' => 'submitted'], 202);
    }

    public function exports(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $rows = DB::table('patient_data_export_requests')->where('portal_account_id', $account->id)->orderByDesc('requested_at')->limit(50)->get(['id', 'scope', 'status', 'requested_at', 'completed_at']);
        return $this->ok($request, ['exports' => $rows]);
    }

    public function createExport(Request $request): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['scope' => 'sometimes|array', 'current_password' => 'required|string']);
        if (! Hash::check($data['current_password'], $request->user()->password)) return $this->error($request, 'The current password is incorrect.', 'CURRENT_PASSWORD_INVALID', 422);
        $pending = DB::table('patient_data_export_requests')->where('portal_account_id', $account->id)->whereIn('status', ['requested', 'queued', 'processing'])->exists();
        if ($pending) return $this->error($request, 'An export request is already being prepared.', 'EXPORT_ALREADY_PENDING', 409);
        $id = (string) Str::uuid();
        DB::table('patient_data_export_requests')->insert(['id' => $id, 'tenant_id' => $account->tenant_id, 'portal_account_id' => $account->id, 'scope' => json_encode(['requested' => $data['scope'] ?? [], 'source' => 'patient_settings']), 'status' => 'requested', 'requested_at' => now()]);
        $this->securityEvent($request, $request->user()->id, $account->tenant_id, 'privacy.export.requested', 'success');
        return $this->ok($request, ['export_reference' => $id, 'status' => 'requested', 'download' => 'not_available_until_authorized_background_processing_completes'], 202);
    }

    public function revokeSharing(Request $request, string $id): JsonResponse
    {
        $account = $this->account($request); if (! $account) return $this->error($request, 'An active patient portal account is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['current_password' => 'required|string']);
        if (! Hash::check($data['current_password'], $request->user()->password)) return $this->error($request, 'The current password is incorrect.', 'CURRENT_PASSWORD_INVALID', 422);
        $changed = DB::table('patient_health_sharing_grants')->where('tenant_id', $account->tenant_id)->where('portal_account_id', $account->id)->where('id', $id)->whereNull('revoked_at')->update(['status' => 'revoked', 'revoked_at' => now()]);
        if (! $changed) return $this->error($request, 'Sharing grant not found or already revoked.', 'NOT_FOUND', 404);
        $this->audit($request, $account, 'privacy.sharing.revoked', 'patient_health_sharing_grant', $id);
        return $this->ok($request, ['revoked' => true, 'id' => $id]);
    }

    public function unavailable(Request $request): JsonResponse
    {
        return $this->error($request, 'This security workflow is disabled until the approved verification/delivery service is configured. No credential, contact, MFA secret or account state was changed.', 'SECURITY_SERVICE_NOT_CONFIGURED', 503);
    }

    private function account(Request $request): ?object { return DB::table('patient_portal_accounts')->where('user_id', $request->user()?->getAuthIdentifier())->where('status', 'active')->first(['id', 'tenant_id', 'status', 'preferred_locale', 'theme', 'created_at']); }
    private function context(object $account): ?array { $links = DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('tenant_id', $account->tenant_id)->where('verification_status', 'verified')->where('is_active', true)->get(['patient_id']); if ($links->isEmpty()) $links = DB::table('patient_portal_links')->where('user_id', request()->user()->getAuthIdentifier())->where('tenant_id', $account->tenant_id)->where('status', 'verified')->whereNull('revoked_at')->get(['patient_id']); return $links->isEmpty() ? null : ['patient_ids' => $links->pluck('patient_id')->map(fn ($id) => (string) $id)->all()]; }
    private function maskEmail(string $email): string { [$local, $domain] = array_pad(explode('@', $email, 2), 2, ''); return $local === '' || $domain === '' ? '***' : substr($local, 0, 1).'***@'.$domain; }
    private function maskContact(string $value, string $type): string { $clean = preg_replace('/\s+/', '', $value) ?: ''; return $type === 'email' ? $this->maskEmail($clean) : (strlen($clean) > 4 ? str_repeat('*', max(0, strlen($clean) - 4)).substr($clean, -4) : '***'); }
    private function safeUserAgent(?string $agent): string { return trim(preg_replace('/\s+/', ' ', (string) $agent)) ?: 'Unknown application'; }
    private function audit(Request $request, object $account, string $action, string $type, string $id): void { DB::table('patient_portal_access_events')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $account->tenant_id, 'portal_account_id' => $account->id, 'action' => $action, 'resource_type' => $type, 'resource_reference' => $id, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['outcome' => 'success']), 'created_at' => now()]); }
    private function securityEvent(Request $request, string $userId, string $tenantId, string $type, string $outcome): void { DB::table('security_events')->insert(['event_type' => $type, 'actor_id' => $userId, 'subject_user_id' => $userId, 'tenant_id' => $tenantId, 'outcome' => $outcome, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['ip' => $request->ip()]), 'created_at' => now()]); }
    private function ok(Request $request, mixed $data, int $status = 200): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function error(Request $request, string $message, string $code, int $status): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
}
