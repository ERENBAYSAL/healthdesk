<?php

namespace Tests\Feature;

use App\Support\Illustrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    public function test_an_unknown_url_shows_the_branded_404_page(): void
    {
        $locale = 'de';
        $this->withSession(['locale' => $locale]);

        $this->get('/boyle-bir-sayfa-yok')->assertNotFound()
            ->assertSee(trans('errors.title_404', [], $locale))
            ->assertSee(trans('errors.home', [], $locale))
            ->assertSee((string) Illustrations::url('error-404'), false);
    }

    public function test_a_missing_record_shows_the_404_page_in_the_users_language(): void
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);

        foreach (self::LOCALES as $locale) {
            $this->withSession(['locale' => $locale])->actingAs($user->fresh())
                ->get(route('doctor.patient-history', 999999))
                ->assertNotFound()
                ->assertSee(trans('errors.title_404', [], $locale));
        }
    }

    public function test_forbidden_pages_show_the_403_page_in_the_users_language(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        foreach (self::LOCALES as $locale) {
            $this->withSession(['locale' => $locale])->actingAs($user->fresh())
                ->get(route('admin.patients'))
                ->assertForbidden()
                ->assertSee(trans('errors.title_403', [], $locale))
                ->assertSee((string) Illustrations::url('error-403'), false);
        }
    }

    public function test_the_500_page_renders_on_its_own_in_every_language(): void
    {
        foreach (self::LOCALES as $locale) {
            app()->setLocale($locale);

            $html = view('errors.500')->render();

            $this->assertStringContainsString(e(trans('errors.title_500', [], $locale)), $html, $locale);
            $this->assertStringContainsString((string) Illustrations::url('error-500'), $html, $locale);
        }

        app()->setLocale('tr');
    }

    public function test_json_clients_still_get_json_errors(): void
    {
        $this->getJson('/api/nothing-here')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_the_error_illustrations_exist(): void
    {
        foreach (['error-403', 'error-404', 'error-500', 'empty-notifications'] as $name) {
            $this->assertNotNull(Illustrations::url($name), $name);
        }
    }

    public function test_an_empty_notification_center_says_there_is_nothing_new(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('notifications.index'))->assertOk()
            ->assertSee(__('notifications.none'));
    }

    public function test_the_error_translations_exist_in_every_language(): void
    {
        $keys = ['title_403', 'desc_403', 'title_404', 'desc_404', 'title_500', 'desc_500', 'home', 'back'];
        $missing = [];

        foreach (self::LOCALES as $locale) {
            foreach ($keys as $key) {
                if (! Lang::hasForLocale("errors.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
