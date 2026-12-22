<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantContextController
{
    public function index(Request $request): JsonResponse
    {
        $contexts = DB::table('user_tenant_memberships as m')->join('tenants as t', 't.id', '=', 'm.tenant_id')->where('m.user_id', $request->user()->getAuthIdentifier())->where('t.is_active', true)->orderBy('t.name')->get(['t.id', 't.name', 't.slug', 'm.role_id']);
        return response()->json(['success' => true, 'message' => 'Authorized contexts retrieved.', 'data' => $contexts, 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }

    public function select(Request $request): JsonResponse
    {
        $data = $request->validate(['tenant_id' => ['required', 'uuid'], 'hospital_id' => ['nullable', 'uuid'], 'branch_id' => ['nullable', 'uuid']]);
        $userId = $request->user()->getAuthIdentifier();
        $member = DB::table('user_tenant_memberships as m')->join('tenants as t', 't.id', '=', 'm.tenant_id')->where('m.user_id', $userId)->where('m.tenant_id', $data['tenant_id'])->where('t.is_active', true)->exists();
        if (! $member) return response()->json(['success' => false, 'message' => 'Tenant membership is not authorized.', 'code' => 'TENANT_CONTEXT_FORBIDDEN'], 403);
        if (! empty($data['hospital_id']) && ! DB::table('user_hospital_memberships as hm')->join('hospitals as h', 'h.id', '=', 'hm.hospital_id')->where('hm.user_id', $userId)->where('hm.hospital_id', $data['hospital_id'])->where('h.tenant_id', $data['tenant_id'])->exists()) return response()->json(['success' => false, 'message' => 'Hospital context is not authorized.', 'code' => 'HOSPITAL_CONTEXT_FORBIDDEN'], 403);
        $branchQuery = DB::table('user_branch_memberships as bm')->join('branches as b', 'b.id', '=', 'bm.branch_id')->where('bm.user_id', $userId)->where('bm.branch_id', $data['branch_id'] ?? null)->where('b.tenant_id', $data['tenant_id']);
        if (! empty($data['hospital_id'])) $branchQuery->where('b.hospital_id', $data['hospital_id']);
        if (! empty($data['branch_id']) && ! $branchQuery->exists()) return response()->json(['success' => false, 'message' => 'Branch context is not authorized.', 'code' => 'BRANCH_CONTEXT_FORBIDDEN'], 403);
        return response()->json(['success' => true, 'message' => 'Context authorized. Send it with subsequent requests.', 'data' => ['tenant_id' => $data['tenant_id'], 'hospital_id' => $data['hospital_id'] ?? null, 'branch_id' => $data['branch_id'] ?? null], 'meta' => ['request_id' => $request->header('X-Request-ID')]]);
    }
}
