<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_api_responses_are_not_cacheable_and_include_baseline_headers(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertSuccessful()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Pragma', 'no-cache');

        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function test_authenticated_endpoints_reject_anonymous_requests(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/files/00000000-0000-0000-0000-000000000000/download')->assertUnauthorized();
    }
}
