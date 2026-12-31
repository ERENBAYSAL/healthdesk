<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAccessPageTest extends TestCase
{
    use RefreshDatabase;

    private function html(string $path): string
    {
        return $this->get($path)->assertOk()->getContent();
    }

    public function test_both_urls_contain_both_forms_and_the_switch_links(): void
    {
        foreach (['/login', '/register'] as $path) {
            $html = $this->html($path);

            $this->assertStringContainsString('action="' . route('login') . '"', $html, $path);
            $this->assertStringContainsString('action="' . route('register') . '"', $html, $path);
            $this->assertStringContainsString('href="' . route('register') . '"', $html, $path);
            $this->assertStringContainsString('href="' . route('login') . '"', $html, $path);
        }
    }

    public function test_each_url_opens_in_its_own_mode(): void
    {
        $this->assertStringContainsString("mode: 'login'", $this->html('/login'));
        $this->assertStringContainsString("mode: 'register'", $this->html('/register'));
    }

    public function test_no_element_id_is_repeated_on_the_page(): void
    {
        foreach (['/login', '/register'] as $path) {
            preg_match_all('/\sid="([^"]+)"/', $this->html($path), $matches);
            $repeated = array_keys(array_filter(array_count_values($matches[1]), fn ($count) => $count > 1));

            $this->assertSame([], $repeated, "{$path}: tekrar eden id: " . implode(', ', $repeated));
        }
    }

    public function test_a_failed_login_returns_in_login_mode_and_keeps_the_email_only_once(): void
    {
        $html = $this->from(route('login'))->followingRedirects()
            ->post('/login', ['email' => 'kimse@example.com', 'password' => 'yanlis-parola'])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("mode: 'login'", $html);
        $this->assertSame(1, substr_count($html, 'value="kimse@example.com"'));
    }

    public function test_an_invalid_registration_returns_in_register_mode_and_keeps_what_was_typed(): void
    {
        $html = $this->from(route('register'))->followingRedirects()
            ->post('/register', [
                'name' => 'Eksik Kisi',
                'email' => 'eksik@example.com',
                'password' => 'Zx7Qm2Kp9Lw',
                'password_confirmation' => 'Baska1Parola',
                'terms' => '1',
            ])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("mode: 'register'", $html);
        $this->assertStringContainsString('value="Eksik Kisi"', $html);
        $this->assertSame(1, substr_count($html, 'value="eksik@example.com"'));
    }

    public function test_the_language_switcher_is_present(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('locale.set', 'en'), false);
    }
}
