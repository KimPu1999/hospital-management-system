<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || in_array($user->status ?? 'active', ['suspended', 'locked', 'deactivated'], true)) return response()->json(['success' => false, 'message' => 'Active authentication is required.', 'code' => 'ACCOUNT_INACTIVE'], 403);
        $membershipQuery = DB::table('user_tenant_memberships as m')->join('tenants as t', 't.id', '=', 'm.tenant_id')->where('m.user_id', $user->getAuthIdentifier())->where('t.is_active', true);
        $requested = $request->header('X-Tenant-ID');
        if ($requested !== null && ! preg_match('/^[0-9a-fA-F-]{36}$/', $requested)) return $this->deny('Invalid tenant context.', 'TENANT_CONTEXT_INVALID', 400);
        if ($requested !== null) {
            $membership = (clone $membershipQuery)->where('m.tenant_id', strtolower($requested))->first(['m.tenant_id']);
            if (! $membership) return $this->deny('Tenant membership is not authorized.', 'TENANT_CONTEXT_FORBIDDEN', 403);
            $tenantId = strtolower($requested);
        } else {
            $memberships = $membershipQuery->pluck('m.tenant_id');
            if ($memberships->count() !== 1) return $this->deny('An authorized X-Tenant-ID is required when multiple or no active memberships exist.', 'TENANT_CONTEXT_REQUIRED', 403);
            $tenantId = (string) $memberships->first();
        }
        $hospitalId = $request->header('X-Hospital-ID');
        if ($hospitalId !== null) {
            if (! preg_match('/^[0-9a-fA-F-]{36}$/', $hospitalId) || ! DB::table('user_hospital_memberships as hm')->join('hospitals as h', 'h.id', '=', 'hm.hospital_id')->where('hm.user_id', $user->getAuthIdentifier())->where('hm.hospital_id', strtolower($hospitalId))->where('h.tenant_id', $tenantId)->exists()) return $this->deny('Hospital context is not authorized.', 'HOSPITAL_CONTEXT_FORBIDDEN', 403);
            $request->attributes->set('hospital_id', strtolower($hospitalId));
        }
        $branchId = $request->header('X-Branch-ID');
        if ($branchId !== null) {
            $branchQuery = DB::table('user_branch_memberships as bm')
                ->join('branches as b', 'b.id', '=', 'bm.branch_id')
                ->where('bm.user_id', $user->getAuthIdentifier())
                ->where('bm.branch_id', strtolower($branchId))
                ->where('b.tenant_id', $tenantId);
            if ($hospitalId !== null) $branchQuery->where('b.hospital_id', strtolower($hospitalId));
            if (! preg_match('/^[0-9a-fA-F-]{36}$/', $branchId) || ! $branchQuery->exists()) return $this->deny('Branch context is not authorized.', 'BRANCH_CONTEXT_FORBIDDEN', 403);
            $request->attributes->set('branch_id', strtolower($branchId));
        }
        $request->attributes->set('tenant_id', $tenantId);
        $request->attributes->set('tenant_context_source', $requested ? 'header' : 'single_membership');
        return $next($request);
    }

    private function deny(string $message, string $code, int $status): Response { return response()->json(['success' => false, 'message' => $message, 'code' => $code], $status); }
}
