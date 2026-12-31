<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
    ];

    public function test_web_responses_carry_the_security_headers(): void
    {
        $response = $this->get(route('doctors.index'))->assertOk();

        foreach (self::HEADERS as $name => $value) {
            $response->assertHeader($name, $value);
        }

        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_api_responses_carry_them_too_even_when_unauthenticated(): void
    {
        $response = $this->getJson('/api/doctors')->assertStatus(401);

        foreach (self::HEADERS as $name => $value) {
            $response->assertHeader($name, $value);
        }
    }

    public function test_hsts_is_sent_only_over_https_in_production(): void
    {
        $this->get('https://localhost/doctors')->assertHeaderMissing('Strict-Transport-Security');

        $this->app->detectEnvironment(fn () => 'production');

        $this->get('http://localhost/doctors')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/doctors')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
