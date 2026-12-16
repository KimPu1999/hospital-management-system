<?php

namespace Tests\Feature;

use Tests\TestCase;

class FoundationHealthTest extends TestCase
{
    public function test_laravel_application_can_respond_to_health_route(): void
    {
        $this->getJson('/api/v1/health')->assertSuccessful();
    }
}
