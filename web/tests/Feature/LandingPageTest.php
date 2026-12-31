<?php

namespace Tests\Feature;

use App\Support\Illustrations;
use App\Support\Specialties;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    public function test_every_specialty_has_an_icon(): void
    {
        $missing = array_filter(Specialties::keys(), fn (string $key) => Illustrations::specialty($key) === null);

        $this->assertSame([], array_values($missing), 'Simgesi olmayan bolumler: ' . implode(', ', $missing));
    }

    public function test_the_how_it_works_images_exist(): void
    {
        foreach (['how-1', 'how-2', 'how-3'] as $name) {
            $this->assertNotNull(Illustrations::url($name), $name);
        }
    }

    public function test_unknown_names_return_nothing(): void
    {
        $this->assertNull(Illustrations::url('does-not-exist'));
        $this->assertNull(Illustrations::specialty('Bilinmeyen Bolum'));
    }

    public function test_the_page_shows_the_illustrations_and_the_department_icons(): void
    {
        Mail::fake();
        $this->seed(DemoSeeder::class);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString((string) Illustrations::specialty('Kardiyoloji'), $html);
    }

    public function test_the_page_lists_the_doctors_and_the_department_counts(): void
    {
        Mail::fake();
        $this->seed(DemoSeeder::class);

        $this->get('/')->assertOk()
            ->assertViewHas('specialties', fn ($rows) => $rows->count() === 12)
            ->assertViewHas('doctorCount', 20)
            ->assertViewHas('featured', fn ($doctors) => $doctors->pluck('id')->all() === [22, 5, 13, 18]);
    }

    public function test_the_page_opens_in_every_language_and_shows_translated_text(): void
    {
        Mail::fake();
        $this->seed(DemoSeeder::class);

        foreach (self::LOCALES as $locale) {
            $this->withSession(['locale' => $locale])->get('/')
                ->assertOk()
                ->assertSee(trans('welcome.hero_title_1', [], $locale))
                ->assertSee(trans('welcome.find_title', [], $locale))
                ->assertSee(trans('welcome.faq_q5', [], $locale));
        }
    }

    public function test_arabic_switches_the_page_direction(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/')->assertOk()->assertSee('dir="rtl"', false);
        $this->withSession(['locale' => 'tr'])->get('/')->assertOk()->assertSee('dir="ltr"', false);
    }

    public function test_the_page_no_longer_loads_the_old_font_service_and_links_the_auth_pages(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('fonts.bunny.net', false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);
    }

    public function test_the_search_panel_works_without_signing_in_and_booking_asks_for_it(): void
    {
        Mail::fake();
        $this->seed(DemoSeeder::class);

        $this->withSession(['locale' => 'tr'])->get('/')->assertOk()
            ->assertSee('action="' . route('doctors.index') . '"', false)
            ->assertSee('08.00 - 18.00')
            ->assertSee(route('appointments.book'), false);

        $this->get(route('doctors.index', ['search' => 'Dr. Onur Tekin']))->assertOk()->assertSee('Dr. Onur Tekin')->assertDontSee('Dr. Merve Polat');
        $this->get(route('appointments.book'))->assertRedirect(route('login'));
    }

    public function test_the_page_opens_without_any_doctor(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="doktorlar"', false);
    }

    public function test_every_language_has_the_same_home_texts(): void
    {
        $keys = array_keys(require lang_path('tr/welcome.php'));

        foreach (self::LOCALES as $locale) {
            $this->assertSame($keys, array_keys(require lang_path("{$locale}/welcome.php")), $locale);
        }
    }
}
