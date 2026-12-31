<?php

namespace App\Support;

class HealthCalculator
{
    public const ACTIVITY = [
        'sedentary' => 1.2,
        'light' => 1.375,
        'moderate' => 1.55,
        'active' => 1.725,
        'very_active' => 1.9,
    ];

    public static function bmi(float $kg, float $cm): float
    {
        $meters = $cm / 100;

        return round($kg / ($meters * $meters), 1);
    }

    /** WHO siniflamasi (yetiskinler icin). */
    public static function bmiCategory(float $bmi): string
    {
        return match (true) {
            $bmi < 18.5 => 'underweight',
            $bmi < 25 => 'normal',
            $bmi < 30 => 'overweight',
            $bmi < 35 => 'obese_1',
            $bmi < 40 => 'obese_2',
            default => 'obese_3',
        };
    }

    /** Boya gore BMI 18.5 - 24.9 araligina denk gelen kilo araligi (kg). @return array{0: float, 1: float} */
    public static function healthyRange(float $cm): array
    {
        $squared = ($cm / 100) ** 2;

        return [round(18.5 * $squared, 1), round(24.9 * $squared, 1)];
    }

    /** Mifflin-St Jeor bazal metabolizma hizi (kcal/gun). */
    public static function bmr(string $sex, float $kg, float $cm, int $age): int
    {
        $base = 10 * $kg + 6.25 * $cm - 5 * $age;

        return (int) round($sex === 'male' ? $base + 5 : $base - 161);
    }

    /** Mevcut kiloyu korumak icin gunluk kalori (kcal). */
    public static function dailyCalories(int $bmr, string $activity): int
    {
        return (int) round($bmr * (self::ACTIVITY[$activity] ?? self::ACTIVITY['sedentary']));
    }

    /** Orta tempolu egzersizde hedef nabiz: 220 - yas degerinin yuzde 50-70'i. @return array{0: int, 1: int} */
    public static function moderatePulse(int $age): array
    {
        return [(int) round((220 - $age) * 0.5), (int) round((220 - $age) * 0.7)];
    }

    /** EFSA yeterli alim degeri: yiyeceklerdeki su dahil gunluk toplam (litre). */
    public static function dailyWater(string $sex): float
    {
        return $sex === 'male' ? 2.5 : 2.0;
    }

    /** Devine formulu (kg). 152.4 cm (5 feet) altinda taban deger kullanilir. */
    public static function idealWeight(string $sex, float $cm): float
    {
        $inchesOverFiveFeet = max(0.0, $cm / 2.54 - 60);

        return round(($sex === 'male' ? 50.0 : 45.5) + 2.3 * $inchesOverFiveFeet, 1);
    }
}
