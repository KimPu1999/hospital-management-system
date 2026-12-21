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

    public function dashboard(Request $request): JsonResponse
    {
        $context = $this->activeContext($request);
        if (! $context) return $this->error('A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403, $request);
        $tenant = $context['tenant_id'];
        $patientIds = $context['patient_ids'];
        $count = static fn (string $table, string $column = 'patient_id'): int => (int) DB::table($table)->where('tenant_id', $tenant)->whereIn($column, $patientIds)->count();

        return response()->json(['success' => true, 'data' => [
            'context' => ['tenant_id' => $tenant, 'patient_ids' => $patientIds],
            'appointments' => $count('appointments'),
            'prescriptions' => (int) DB::table('prescriptions')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('signed_at')->whereNull('cancelled_at')->count(),
            'laboratory_results' => (int) DB::table('laboratory_diagnostic_reports')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('released_at')->count(),
            'radiology_reports' => (int) DB::table('radiology_reports')->where('tenant_id', $tenant)->whereIn('patient_id', $patientIds)->whereNotNull('released_at')->count(),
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
        $links = DB::table('patient_account_links')->where('portal_account_id', $account->id)->where('tenant_id', $account->tenant_id)->where('verification_status', 'verified')->where('is_active', true)->get(['tenant_id', 'patient_id']);
        if ($links->isEmpty()) $links = DB::table('patient_portal_links')->where('user_id', $account->user_id)->where('tenant_id', $account->tenant_id)->where('status', 'verified')->whereNull('revoked_at')->get(['tenant_id', 'patient_id']);
        return $links;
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
