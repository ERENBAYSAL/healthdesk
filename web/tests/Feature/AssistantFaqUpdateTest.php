<?php

namespace Tests\Feature;

use Tests\TestCase;

class AssistantFaqUpdateTest extends TestCase
{
    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    public function test_the_invoice_answer_says_invoices_are_created_automatically(): void
    {
        $answer = trans('assistant.faqs', [], 'tr')[8]['answer'];

        $this->assertStringNotContainsString('doktorunuz tarafından muayene sonrası kesilir', $answer);
        $this->assertStringContainsString('otomatik oluşturulur', $answer);
    }

    public function test_the_account_deletion_answer_points_patients_to_the_profile_page(): void
    {
        $answer = trans('assistant.faqs', [], 'tr')[28]['answer'];

        $this->assertStringNotContainsString('iletişime geçin', $answer);
        $this->assertStringContainsString('Profil sayfasındaki', $answer);
    }

    public function test_every_language_keeps_the_same_number_of_answers_and_the_same_line_structure(): void
    {
        foreach (self::LOCALES as $locale) {
            $faqs = trans('assistant.faqs', [], $locale);

            $this->assertCount(47, $faqs, $locale);
            $this->assertSame(3, substr_count($faqs[8]['answer'], "\n"), "{$locale}: fatura cevabi");
            $this->assertSame(0, substr_count($faqs[28]['answer'], "\n"), "{$locale}: hesap silme cevabi");
        }
    }
}
