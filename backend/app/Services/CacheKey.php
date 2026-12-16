<?php

namespace App\Services;

/**
 * Builds non-sensitive, tenant-scoped cache keys. Never pass names, tokens,
 * passwords, or clinical payloads to this helper.
 */
final class CacheKey
{
    public static function make(string $resource, string $identifier, ?string $tenantId = null, ?string $scope = null): string
    {
        $parts = [
            'medicore',
            (string) config('app.env', 'production'),
            'v1',
            $tenantId ?: 'global',
            $scope ?: 'shared',
            trim($resource, ':\/'),
            $identifier,
        ];

        return implode(':', array_map(static fn (string $part): string => preg_replace('/[^A-Za-z0-9_.-]/', '_', $part), $parts));
    }
}
