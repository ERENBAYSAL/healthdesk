<?php

namespace Tests\Feature;

use App\Support\Specialties;
use App\Support\Triage;
use Tests\TestCase;

class TriageSpecialtyTranslationTest extends TestCase
{
    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    /** @return list<string> */
    private function recommendedSpecialties(): array
    {
        app()->setLocale('tr');

        $map = Triage::MAP;

        return collect($map)
            ->flatMap(fn (array $category) => array_merge(array_values($category['mapping']), [$category['default']]))
            ->unique()
            ->values()
            ->all();
    }

    public function test_the_triage_can_recommend_the_ear_nose_and_throat_specialty(): void
    {
        $this->assertContains('Kulak Burun Boğaz Hastalıkları', $this->recommendedSpecialties());
    }

    public function test_every_specialty_the_triage_can_recommend_is_a_real_specialty(): void
    {
        foreach ($this->recommendedSpecialties() as $specialty) {
            $this->assertContains($specialty, Specialties::keys(), $specialty);
        }
    }

    public function test_every_specialty_the_triage_can_recommend_is_translated_in_every_language(): void
    {
        foreach ($this->recommendedSpecialties() as $specialty) {
            foreach (self::LOCALES as $locale) {
                $this->assertTrue(
                    app('translator')->has('specialties.' . $specialty, $locale, false),
                    "{$locale}: {$specialty} cevirisi yok"
                );
            }
        }
    }
}
