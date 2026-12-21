<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

Broadcast::channel('users.{userId}', static function ($user, string $userId): bool {
    return (string) $user->getAuthIdentifier() === $userId;
});

Broadcast::channel('tenants.{tenantId}.notifications', static function ($user, string $tenantId): bool {
    return DB::table('user_tenant_memberships')
        ->where('user_id', $user->getAuthIdentifier())
        ->where('tenant_id', $tenantId)
        ->exists();
});

Broadcast::channel('tenants.{tenantId}.hospitals.{hospitalId}.appointments', static function ($user, string $tenantId, string $hospitalId): bool {
    return DB::table('user_role_assignments')
        ->where('user_id', $user->getAuthIdentifier())
        ->where('tenant_id', $tenantId)
        ->where('hospital_id', $hospitalId)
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
    return DB::table('patient_portal_links')
        ->where('user_id', $user->getAuthIdentifier())
        ->where('patient_id', $patientId)
        ->where('status', 'verified')
        ->whereNull('revoked_at')
        ->exists()
        || DB::table('patient_account_links as l')
            ->join('patient_portal_accounts as a', 'a.id', '=', 'l.portal_account_id')
            ->where('a.user_id', $user->getAuthIdentifier())
            ->where('l.patient_id', $patientId)
            ->where('l.verification_status', 'verified')
            ->where('l.is_active', true)
            ->where('a.status', 'active')
            ->exists();
});
