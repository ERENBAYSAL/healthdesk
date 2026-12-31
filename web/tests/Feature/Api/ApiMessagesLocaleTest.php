<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ApiMessagesLocaleTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    public function test_every_language_has_every_api_message(): void
    {
        $expected = array_keys(require lang_path('tr/api.php'));
        sort($expected);
        $this->assertNotEmpty($expected);

        foreach (self::LOCALES as $locale) {
            $messages = require lang_path($locale . '/api.php');
            $found = array_keys($messages);
            sort($found);

            $this->assertSame($expected, $found, $locale);

            foreach ($messages as $key => $text) {
                $this->assertNotSame('', trim((string) $text), "{$locale}.{$key}");
            }
        }
    }

    public function test_login_errors_come_back_in_the_requested_language(): void
    {
        foreach (['ar', 'de', 'ja'] as $locale) {
            $response = $this->postJson(
                '/api/login',
                ['email' => 'yok@example.com', 'password' => 'Yanlis123x'],
                ['Accept-Language' => $locale]
            );

            $response->assertStatus(401);
            $this->assertSame((require lang_path($locale . '/api.php'))['invalid_credentials'], $response->json('message'), $locale);
        }
    }

    public function test_a_forbidden_message_is_translated(): void
    {
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        Sanctum::actingAs($doctorUser);

        $response = $this->getJson(
            '/api/doctors/' . $doctor->id . '/slots?date=' . now()->addDay()->toDateString(),
            ['Accept-Language' => 'de']
        );

        $response->assertStatus(403);
        $this->assertSame((require lang_path('de/api.php'))['patients_only'], $response->json('message'));
    }

    public function test_no_controller_hardcodes_an_api_message(): void
    {
        foreach (File::allFiles(app_path('Http/Controllers')) as $file) {
            $this->assertSame(
                0,
                preg_match("/'message'\s*=>\s*'/", $file->getContents()),
                $file->getRelativePathname() . ' contains a hard-coded message; use __(\'api.key\') instead.'
            );
        }
    }
}
