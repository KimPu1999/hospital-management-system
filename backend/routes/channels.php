<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

Broadcast::channel('users.{userId}', static function ($user, string $userId): bool {
    return (string) $user->getAuthIdentifier() === $userId
        && (bool) $user->is_active
        && in_array($user->status ?? 'active', ['active'], true);
});

Broadcast::channel('tenants.{tenantId}.notifications', static function ($user, string $tenantId): bool {
    return (bool) $user->is_active
        && in_array($user->status ?? 'active', ['active'], true)
        && DB::table('user_tenant_memberships as m')
            ->join('tenants as t', 't.id', '=', 'm.tenant_id')
            ->where('m.user_id', $user->getAuthIdentifier())
            ->where('m.tenant_id', $tenantId)
            ->where('t.is_active', true)
            ->exists();
});

Broadcast::channel('tenants.{tenantId}.hospitals.{hospitalId}.appointments', static function ($user, string $tenantId, string $hospitalId): bool {
    return (bool) $user->is_active
        && in_array($user->status ?? 'active', ['active'], true)
        && DB::table('user_role_assignments as a')
            ->join('tenants as t', 't.id', '=', 'a.tenant_id')
            ->join('hospitals as h', 'h.id', '=', 'a.hospital_id')
            ->where('a.user_id', $user->getAuthIdentifier())
            ->where('a.tenant_id', $tenantId)
            ->where('a.hospital_id', $hospitalId)
            ->where('t.is_active', true)
            ->where('h.tenant_id', $tenantId)
            ->exists();
});

Broadcast::channel('conversations.{conversationId}', static function ($user, string $conversationId): bool {
    return DB::table('conversation_participants')
        ->where('conversation_id', $conversationId)
        ->where('user_id', $user->getAuthIdentifier())
        ->whereNull('left_at')
        ->exists();
});

Broadcast::channel('patients.{patientId}.queue', static function ($user, string $patientId): bool {
    return DB::table('patient_account_links as l')
            ->join('patient_portal_accounts as a', 'a.id', '=', 'l.portal_account_id')
            ->join('tenants as t', 't.id', '=', 'l.tenant_id')
            ->where('a.user_id', $user->getAuthIdentifier())
            ->where('l.patient_id', $patientId)
            ->whereColumn('a.tenant_id', 'l.tenant_id')
            ->where('l.verification_status', 'verified')
            ->where('l.is_active', true)
            ->where('a.status', 'active')
            ->where('t.is_active', true)
            ->exists();
});
