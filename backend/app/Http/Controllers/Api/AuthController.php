<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController
{
    public function login(Request $request): JsonResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => 'required|email:rfc', 'password' => 'required|string|max:128']);
        $key = 'login:'.sha1($data['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) return response()->json(['success' => false, 'message' => 'Unable to authenticate with the supplied credentials.', 'code' => 'AUTHENTICATION_THROTTLED'], 429, ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        $user = User::where('email', $data['email'])->first();
        $valid = $user && $user->is_active && ! in_array($user->status ?? 'active', ['suspended', 'locked', 'deactivated'], true) && Hash::check($data['password'], $user->password);
        if (! $valid) { RateLimiter::hit($key, 60); $this->securityEvent($request, 'login.failure', $user?->id, 'failure'); return response()->json(['success' => false, 'message' => 'Unable to authenticate with the supplied credentials.', 'code' => 'INVALID_CREDENTIALS'], 401); }
        $mfa = $this->mfaData($user->id);
        if ($mfa['enabled'] || $mfa['required']) {
            // Do not create a fully authenticated browser session until the
            // approved MFA challenge workflow is available and completed.
            $this->securityEvent($request, 'login.mfa_required', $user->id, 'pending');
            return response()->json(['success' => false, 'message' => 'Additional verification is required before this session can be created.', 'code' => 'MFA_REQUIRED', 'data' => ['mfa' => $mfa]], 409);
        }
        RateLimiter::clear($key); $request->session()->regenerate(); Auth::guard('web')->login($user); $user->forceFill(['last_login_at' => now()])->save(); $this->recordSession($request, $user); $this->securityEvent($request, 'login.success', $user->id, 'success');
        return response()->json(['success' => true, 'message' => 'Login successful', 'data' => ['user' => $user, 'mfa' => $mfa]]);
    }

    public function logout(Request $request): JsonResponse
    {
        if (! $request->user()) return response()->json(['success' => false, 'message' => 'Unauthenticated.', 'code' => 'UNAUTHENTICATED'], 401);
        $this->revokeSession($request); $this->securityEvent($request, 'logout', $request->user()->getAuthIdentifier(), 'success'); Auth::guard('web')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return response()->json(['success' => true, 'message' => 'Logged out']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $roles = DB::table('user_role_assignments as ura')->join('roles as r', 'r.id', '=', 'ura.role_id')->where('ura.user_id', $user->getAuthIdentifier())->pluck('r.name')->unique()->values();
        $permissions = DB::table('role_permissions as rp')->join('user_role_assignments as ura', 'ura.role_id', '=', 'rp.role_id')->join('permissions as p', 'p.id', '=', 'rp.permission_id')->where('ura.user_id', $user->getAuthIdentifier())->pluck('p.name')->unique()->values();
        $contexts = DB::table('user_tenant_memberships as m')->join('tenants as t', 't.id', '=', 'm.tenant_id')->where('m.user_id', $user->getAuthIdentifier())->where('t.is_active', true)->get(['t.id', 't.name', 't.slug']);
        return response()->json(['success' => true, 'data' => ['user' => $user, 'roles' => $roles, 'permissions' => $permissions, 'contexts' => $contexts, 'mfa' => $this->mfaData($user->getAuthIdentifier())]]);
    }

    public function mfaStatus(Request $request): JsonResponse { return response()->json(['success' => true, 'data' => $this->mfaData($request->user()->getAuthIdentifier())]); }

    public function sessions(Request $request): JsonResponse
    {
        $rows = DB::table('sessions')->where('user_id', $request->user()->getAuthIdentifier())->whereNull('revoked_at')->where('expires_at', '>', now())->orderByDesc('last_active_at')->get(['id', 'ip_address', 'user_agent', 'last_active_at', 'expires_at', 'created_at']);
        return response()->json(['success' => true, 'data' => $rows, 'meta' => ['pagination' => ['page' => 1, 'per_page' => $rows->count(), 'total' => $rows->count()]]]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => 'required|string', 'password' => 'required|string|min:12|max:128|confirmed']); $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) return response()->json(['success' => false, 'message' => 'The current password is incorrect.', 'code' => 'CURRENT_PASSWORD_INVALID'], 422);
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        $currentHash = hash('sha256', $request->session()->getId());
        DB::table('sessions')->where('user_id', $user->id)->whereNull('revoked_at')->where('session_hash', '<>', $currentHash)->update(['revoked_at' => now()]);
        $request->session()->regenerate();
        DB::table('sessions')->where('session_hash', $currentHash)->update(['session_hash' => hash('sha256', $request->session()->getId()), 'last_active_at' => now(), 'expires_at' => now()->addMinutes((int) config('session.lifetime', 120))]);
        $this->securityEvent($request, 'password.changed', $user->getAuthIdentifier(), 'success');
        return response()->json(['success' => true, 'message' => 'Password changed successfully.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email:rfc']); $key = 'forgot-password:'.sha1(strtolower($data['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 3)) return response()->json(['success' => false, 'message' => 'Please try again later.', 'code' => 'RECOVERY_THROTTLED'], 429);
        RateLimiter::hit($key, 300);
        if (! config('mail.default') || config('mail.default') === 'log' || ! config('mail.mailers.'.config('mail.default'))) return response()->json(['success' => false, 'message' => 'Password recovery email is not configured in this environment.', 'code' => 'PASSWORD_RECOVERY_NOT_CONFIGURED'], 503);
        return response()->json(['success' => true, 'message' => 'If the account exists, recovery instructions will be sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email:rfc', 'token' => 'required|string', 'password' => 'required|string|min:12|max:128|confirmed']); $email = strtolower($data['email']);
        $reset = DB::table('password_reset_tokens')->where('email', $email)->whereNull('used_at')->where('expires_at', '>', now())->first();
        if (! $reset || ! Hash::check($data['token'], $reset->token_hash)) return response()->json(['success' => false, 'message' => 'The password reset request is invalid or expired.', 'code' => 'RESET_TOKEN_INVALID'], 422);
        $user = User::where('email', $email)->whereNotIn('status', ['suspended', 'locked', 'deactivated'])->first();
        if (! $user) return response()->json(['success' => false, 'message' => 'The password reset request is invalid or expired.', 'code' => 'RESET_TOKEN_INVALID'], 422);
        DB::transaction(function () use ($user, $data, $email): void { $user->forceFill(['password' => Hash::make($data['password'])])->save(); DB::table('password_reset_tokens')->where('email', $email)->update(['used_at' => now()]); DB::table('sessions')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]); });
        $this->securityEvent($request, 'password.reset', $user->id, 'success'); return response()->json(['success' => true, 'message' => 'Password reset completed.']);
    }

    private function mfaData(string $userId): array { $settings = DB::table('user_mfa_settings')->where('user_id', $userId)->first(['enabled_at', 'confirmed_at', 'disabled_at', 'enforcement_required']); return ['enabled' => (bool) ($settings?->confirmed_at && ! $settings?->disabled_at), 'required' => (bool) ($settings?->enforcement_required ?? false), 'enrollment' => $settings ? 'configured' : 'not_configured']; }
    private function recordSession(Request $request, User $user): void { try { DB::table('sessions')->insert(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'session_hash' => hash('sha256', $request->session()->getId()), 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 500), 'last_active_at' => now(), 'expires_at' => now()->addMinutes((int) config('session.lifetime', 120)), 'created_at' => now()]); } catch (\Throwable) {} }
    private function revokeSession(Request $request): void { try { DB::table('sessions')->where('session_hash', hash('sha256', $request->session()->getId()))->whereNull('revoked_at')->update(['revoked_at' => now()]); } catch (\Throwable) {} }
    private function securityEvent(Request $request, string $type, ?string $userId, string $outcome): void { try { DB::table('security_events')->insert(['event_type' => $type, 'actor_id' => $userId, 'subject_user_id' => $userId, 'outcome' => $outcome, 'request_id' => $request->header('X-Request-ID'), 'metadata' => json_encode(['ip' => $request->ip()]), 'created_at' => now()]); } catch (\Throwable) {} }
}
