<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PatientPortalScope
{
    /**
     * Resolve only verified, active patient links for the current account and
     * tenant. The returned map is intentionally small and is safe to use as an
     * object-level authorization boundary in portal controllers.
     */
    public function resolve(Request $request): ?array
    {
        $userId = $request->user()?->getAuthIdentifier();
        $tenantId = $request->attributes->get('tenant_id') ?: $request->header('X-Tenant-ID');
        if (! $userId || ! is_string($tenantId)) return null;

        $account = DB::table('patient_portal_accounts')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->first(['id', 'tenant_id']);

        $patients = [];
        $patientLinks = [];

        if ($account) {
            $links = DB::table('patient_account_links')
                ->where('tenant_id', $tenantId)
                ->where('portal_account_id', $account->id)
                ->where('verification_status', 'verified')
                ->where('is_active', true)
                ->get(['id', 'patient_id']);
            foreach ($links as $link) {
                $patients[(string) $link->patient_id] = true;
                $patientLinks[(string) $link->patient_id] = (string) $link->id;
            }
        }

        // Phase 05 legacy links remain a valid source until all accounts are
        // migrated to patient_account_links.
        $legacyLinks = DB::table('patient_portal_links')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'verified')
            ->whereNull('revoked_at')
            ->get(['patient_id']);
        foreach ($legacyLinks as $link) $patients[(string) $link->patient_id] = true;

        if (! $account || $patients === []) return null;

        return [
            'tenant_id' => (string) $tenantId,
            'account_id' => (string) $account->id,
            'patient_ids' => array_keys($patients),
            'patient_links' => $patientLinks,
        ];
    }

    public function deny(Request $request): array
    {
        return [
            'success' => false,
            'message' => 'A verified, active patient portal identity is required.',
            'code' => 'PATIENT_PORTAL_FORBIDDEN',
            'meta' => ['request_id' => $request->header('X-Request-ID')],
        ];
    }
}
