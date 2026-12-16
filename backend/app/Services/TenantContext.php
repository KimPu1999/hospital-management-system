<?php

namespace App\Services;

use Illuminate\Http\Request;

class TenantContext
{
    public function id(Request $request): ?string
    {
        $tenantId = $request->attributes->get('tenant_id');
        if (! is_string($tenantId) || ! preg_match('/^[0-9a-fA-F-]{36}$/', $tenantId)) return null;
        return strtolower($tenantId);
    }
}
