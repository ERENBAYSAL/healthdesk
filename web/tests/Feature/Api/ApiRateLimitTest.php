<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_authenticated_requests_are_limited_per_user(): void
    {
        Sanctum::actingAs($this->makeUser('patient'));

        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/me')->assertOk();
        }

        $this->getJson('/api/me')->assertStatus(429);

        // Sinir kullanici basinadir: baska bir hesap etkilenmez.
        Sanctum::actingAs($this->makeUser('patient'));
        $this->getJson('/api/me')->assertOk();
    }
}
