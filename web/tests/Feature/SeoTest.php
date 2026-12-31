<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    private const KEYS = ['home', 'doctors', 'privacy', 'terms'];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function description(string $text): string
    {
        return '<meta name="description" content="' . e($text) . '">';
    }

    private function canonical(string $url): string
    {
        return '<link rel="canonical" href="' . $url . '">';
    }

    public function test_the_landing_page_has_search_and_share_tags(): void
    {
        $response = $this->withSession(['locale' => 'tr'])->get('/')->assertOk();

        $response->assertSee('<title>HealthDesk</title>', false)
            ->assertSee($this->description(__('seo.home')), false)
            ->assertSee($this->canonical(url('/')), false)
            ->assertSee('<meta property="og:title" content="HealthDesk">', false)
            ->assertSee('<meta property="og:locale" content="tr_TR">', false)
            ->assertSee('<meta property="og:image" content="' . asset('images/hero.jpg') . '">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<link rel="icon" href="' . asset('favicon.ico') . '">', false)
            ->assertDontSee('noindex', false);
    }

    public function test_the_landing_page_follows_the_selected_language(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/')->assertOk()
            ->assertSee('<meta property="og:locale" content="ar_SA">', false)
            ->assertSee($this->description(trans('seo.home', [], 'ar')), false)
            ->assertSee('dir="rtl"', false);
    }

    public function test_the_public_doctor_list_has_its_own_description(): void
    {
        $this->withSession(['locale' => 'tr'])->get(route('doctors.index'))->assertOk()
            ->assertSee('<title>' . e('HealthDesk — ' . __('doctors.title')) . '</title>', false)
            ->assertSee($this->description(__('seo.doctors')), false)
            ->assertSee($this->canonical(route('doctors.index')), false);
    }

    public function test_the_legal_pages_have_their_own_descriptions(): void
    {
        foreach (['privacy' => 'legal.privacy', 'terms' => 'legal.terms'] as $key => $route) {
            $this->withSession(['locale' => 'tr'])->get(route($route))->assertOk()
                ->assertSee($this->description(__('seo.' . $key)), false)
                ->assertSee($this->canonical(route($route)), false);
        }
    }

    public function test_the_login_page_is_not_indexed(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('<meta name="description"', false);
    }

    public function test_signed_in_pages_are_not_indexed(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('<meta name="description"', false)
            ->assertDontSee('og:title', false);
    }

    public function test_error_pages_are_not_indexed(): void
    {
        $this->get('/bu-sayfa-yok')->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_robots_txt_hides_private_areas_but_keeps_public_pages_open(): void
    {
        $response = $this->get('/robots.txt')->assertOk();

        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));

        $body = $response->getContent();
        $this->assertStringContainsString('Sitemap: ' . url('/sitemap.xml'), $body);

        preg_match_all('/^Disallow: (\S+)$/m', $body, $matches);
        $rules = $matches[1];
        $this->assertNotEmpty($rules);

        foreach (['/', '/doctors', '/gizlilik', '/kullanim-kosullari'] as $public) {
            foreach ($rules as $rule) {
                $this->assertFalse(str_starts_with($public, $rule), "{$rule} yanlislikla {$public} sayfasini engelliyor");
            }
        }

        foreach (['/admin/dashboard', '/staff/patients', '/api/me', '/dashboard', '/doctor/calendar', '/patient/profile', '/appointments/book', '/invoices/1/pay'] as $private) {
            $blocked = collect($rules)->contains(fn (string $rule) => str_starts_with($private, $rule));
            $this->assertTrue($blocked, "{$private} engellenmemis");
        }
    }

    public function test_the_sitemap_is_valid_and_lists_the_public_pages(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $locations = array_map('strval', $xml->xpath('//s:loc'));

        $this->assertSame([url('/'), route('doctors.index'), route('legal.privacy'), route('legal.terms')], $locations);
    }

    public function test_every_language_has_the_search_descriptions(): void
    {
        foreach (self::LOCALES as $locale) {
            $texts = require lang_path($locale . '/seo.php');

            foreach (self::KEYS as $key) {
                $text = trim((string) ($texts[$key] ?? ''));

                $this->assertNotSame('', $text, "{$locale}.{$key}");
                $this->assertLessThanOrEqual(200, mb_strlen($text), "{$locale}.{$key} cok uzun");
            }
        }
    }

    public function test_unused_third_party_fonts_are_not_loaded(): void
    {
        foreach (['layouts/app.blade.php', 'legal/page.blade.php'] as $file) {
            $this->assertStringNotContainsString('fonts.bunny.net', file_get_contents(resource_path('views/' . $file)), $file);
        }

        $this->get(route('legal.privacy'))->assertOk()->assertDontSee('fonts.bunny.net', false);
    }
}
