<?php

namespace App\Support;

use App\Models\Patient;
use App\Models\TriageResult;

/** Hizli degerlendirme kurallari: cevaplardan bolum ve aciliyet cikarir. Web ve mobil uygulama ortak kullanir. */
class Triage
{
    public const DURATIONS = ['new', 'few_days', 'week_plus'];

    public const SEVERITIES = ['mild', 'moderate', 'severe'];

    public const MAP = [
        'chest' => [
            'mapping' => ['radiates' => 'Kardiyoloji', 'exertion' => 'Kardiyoloji', 'cough' => 'Göğüs Hastalıkları', 'eating' => 'Gastroenteroloji', 'sweating' => 'Kardiyoloji', 'palpitation' => 'Kardiyoloji'],
            'weights' => ['radiates' => 4, 'exertion' => 3, 'cough' => 1, 'eating' => 1, 'sweating' => 3, 'palpitation' => 2],
            'redFlags' => ['radiates', 'sweating'],
            'default' => 'Kardiyoloji',
        ],
        'abdomen' => [
            'mapping' => ['upper' => 'Gastroenteroloji', 'lower_side' => 'Üroloji', 'sudden_severe' => 'Genel Cerrahi', 'general' => 'Dahiliye', 'gi_bleeding' => 'Gastroenteroloji', 'bowel_change' => 'Gastroenteroloji'],
            'weights' => ['sudden_severe' => 4, 'lower_side' => 2, 'upper' => 1, 'general' => 0, 'gi_bleeding' => 4, 'bowel_change' => 1],
            'redFlags' => ['sudden_severe', 'gi_bleeding'],
            'default' => 'Dahiliye',
        ],
        'head' => [
            'mapping' => ['vision' => 'Göz Hastalıkları', 'weakness' => 'Nöroloji', 'chronic' => 'Nöroloji', 'other' => 'Dahiliye', 'worst_headache' => 'Nöroloji', 'light_sound' => 'Nöroloji'],
            'weights' => ['weakness' => 4, 'vision' => 2, 'chronic' => 0, 'other' => 0, 'worst_headache' => 4, 'light_sound' => 1],
            'redFlags' => ['weakness', 'worst_headache'],
            'default' => 'Nöroloji',
        ],
        'back' => [
            'mapping' => ['movement' => 'Ortopedi', 'urinary' => 'Üroloji', 'injury' => 'Ortopedi', 'radiating_leg' => 'Ortopedi', 'numbness' => 'Ortopedi', 'night_pain' => 'Ortopedi'],
            'weights' => ['urinary' => 3, 'injury' => 2, 'radiating_leg' => 2, 'movement' => 0, 'numbness' => 4, 'night_pain' => 2],
            'redFlags' => ['numbness'],
            'default' => 'Ortopedi',
        ],
        'general' => [
            'mapping' => ['fatigue' => 'Dahiliye', 'weight' => 'Dahiliye', 'fever' => 'Dahiliye', 'skin' => 'Dermatoloji', 'breathless_rest' => 'Göğüs Hastalıkları', 'thirst' => 'Dahiliye'],
            'weights' => ['fever' => 2, 'weight' => 1, 'fatigue' => 0, 'skin' => 0, 'breathless_rest' => 3, 'thirst' => 1],
            'redFlags' => ['breathless_rest'],
            'default' => 'Dahiliye',
        ],
        'child' => [
            'mapping' => ['high_fever' => 'Çocuk Sağlığı ve Hastalıkları', 'breathing' => 'Çocuk Sağlığı ve Hastalıkları', 'rash' => 'Çocuk Sağlığı ve Hastalıkları', 'feeding' => 'Çocuk Sağlığı ve Hastalıkları', 'lethargic' => 'Çocuk Sağlığı ve Hastalıkları', 'dehydration' => 'Çocuk Sağlığı ve Hastalıkları'],
            'weights' => ['breathing' => 4, 'high_fever' => 3, 'rash' => 2, 'feeding' => 1, 'lethargic' => 4, 'dehydration' => 3],
            'redFlags' => ['breathing', 'lethargic'],
            'default' => 'Çocuk Sağlığı ve Hastalıkları',
        ],
        'eye' => [
            'mapping' => ['sudden_loss' => 'Göz Hastalıkları', 'pain' => 'Göz Hastalıkları', 'redness' => 'Göz Hastalıkları', 'blurry' => 'Göz Hastalıkları', 'flashes' => 'Göz Hastalıkları', 'dryness' => 'Göz Hastalıkları'],
            'weights' => ['sudden_loss' => 4, 'pain' => 2, 'redness' => 1, 'blurry' => 0, 'flashes' => 4, 'dryness' => 0],
            'redFlags' => ['sudden_loss', 'flashes'],
            'default' => 'Göz Hastalıkları',
        ],
        'skin' => [
            'mapping' => ['spreading' => 'Dermatoloji', 'itching' => 'Dermatoloji', 'mole_change' => 'Dermatoloji', 'mild' => 'Dermatoloji', 'allergic_swelling' => 'Dermatoloji', 'chronic_dry' => 'Dermatoloji'],
            'weights' => ['spreading' => 2, 'mole_change' => 2, 'itching' => 1, 'mild' => 0, 'allergic_swelling' => 4, 'chronic_dry' => 0],
            'redFlags' => ['allergic_swelling'],
            'default' => 'Dermatoloji',
        ],
        'ent' => [
            'mapping' => ['severe_throat' => 'Kulak Burun Boğaz Hastalıkları', 'ear_pain' => 'Kulak Burun Boğaz Hastalıkları', 'sinus' => 'Kulak Burun Boğaz Hastalıkları', 'voice' => 'Kulak Burun Boğaz Hastalıkları', 'airway' => 'Kulak Burun Boğaz Hastalıkları', 'tinnitus_dizzy' => 'Kulak Burun Boğaz Hastalıkları'],
            'weights' => ['severe_throat' => 3, 'ear_pain' => 1, 'sinus' => 0, 'voice' => 0, 'airway' => 4, 'tinnitus_dizzy' => 1],
            'redFlags' => ['severe_throat', 'airway'],
            'default' => 'Kulak Burun Boğaz Hastalıkları',
        ],
    ];

    /** @return array<string, array<string, mixed>> */
    public static function categories(): array
    {
        $categories = [];

        foreach (self::MAP as $key => $rules) {
            $categories[$key] = ['label' => __("triage.categories.{$key}.label"), 'questions' => trans("triage.categories.{$key}.questions")] + $rules;
        }

        return $categories;
    }

    /**
     * @param  array<string, mixed>  $answers  soru => yes|no
     * @return array{specialty: string, urgency: string, recommendation: string}
     */
    public static function analyze(string $key, array $answers, string $duration, string $severity): array
    {
        $rules = self::MAP[$key];
        $yes = array_keys(array_filter($answers, fn (mixed $value) => $value === 'yes'));

        $votes = [];
        foreach ($yes as $question) {
            if (isset($rules['mapping'][$question])) {
                $votes[$rules['mapping'][$question]] = ($votes[$rules['mapping'][$question]] ?? 0) + 1;
            }
        }
        arsort($votes);

        $score = match ($severity) {
            'severe' => 4,
            'moderate' => 2,
            default => 0,
        } + match ($duration) {
            'new' => 2,
            'few_days' => 1,
            default => 0,
        };

        foreach ($yes as $question) {
            $score += $rules['weights'][$question] ?? 1;
        }

        $urgency = match (true) {
            array_intersect($rules['redFlags'], $yes) !== [] || $score >= 7 => 'critical',
            $score >= 3 => 'moderate',
            default => 'low',
        };

        return [
            'specialty' => array_key_first($votes) ?? $rules['default'],
            'urgency' => $urgency,
            'recommendation' => __('triage.recommendation_' . $urgency),
        ];
    }

    /** @param array<string, mixed> $answers @param array{specialty: string, urgency: string, recommendation: string} $result */
    public static function save(Patient $patient, string $key, array $answers, string $duration, string $severity, array $result): TriageResult
    {
        return TriageResult::create([
            'patient_id' => $patient->id,
            'category_key' => $key,
            'category_label' => __("triage.categories.{$key}.label"),
            'specialty' => $result['specialty'],
            'urgency_level' => $result['urgency'],
            'duration' => $duration,
            'severity' => $severity,
            'answers' => $answers,
        ]);
    }
}
