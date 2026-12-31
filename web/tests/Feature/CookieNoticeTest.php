<?php

namespace Tests\Feature;

use Tests\TestCase;

class CookieNoticeTest extends TestCase
{
    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    public function test_every_language_has_the_cookie_section_in_the_privacy_policy(): void
    {
        foreach (self::LOCALES as $locale) {
            $texts = require lang_path($locale . '/legal.php');
            $sections = $texts['privacy_sections'];

            $this->assertCount(13, $sections, $locale);
            $this->assertStringStartsWith('13.', $sections[12]['title'], $locale);
            $this->assertGreaterThan(60, mb_strlen($sections[12]['body']), $locale);
        }
    }

    public function test_the_privacy_page_shows_the_cookie_section(): void
    {
        foreach (['tr', 'en', 'ar'] as $locale) {
            $texts = require lang_path($locale . '/legal.php');

            $this->withSession(['locale' => $locale])->get(route('legal.privacy'))->assertOk()
                ->assertSee($texts['privacy_sections'][12]['title']);
        }
    }
}
