<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hastanin evde olcup kendisinin yazdigi deger (tansiyonda value = buyuk, value2 = kucuk). */
class Measurement extends Model
{
    public const TYPES = ['pressure', 'glucose', 'weight'];

    public const UNITS = ['pressure' => 'mmHg', 'glucose' => 'mg/dL', 'weight' => 'kg'];

    protected $fillable = ['patient_id', 'type', 'value', 'value2', 'context', 'measured_at'];

    protected function casts(): array
    {
        return ['value' => 'float', 'value2' => 'float', 'measured_at' => 'datetime'];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function label(): string
    {
        $text = $this->type === 'pressure' ? (int) $this->value . '/' . (int) $this->value2 : rtrim(rtrim(number_format($this->value, 1, '.', ''), '0'), '.');

        return $text . ' ' . self::UNITS[$this->type];
    }

    /** Beklemeden dikkat cekilmesi gereken degerler icin ceviri anahtari. Teshis degildir. */
    public function warning(): ?string
    {
        return match (true) {
            $this->type === 'pressure' && ($this->value >= 180 || $this->value2 >= 120) => 'care.warn_pressure',
            $this->type === 'glucose' && $this->value < 70 => 'care.warn_glucose_low',
            $this->type === 'glucose' && $this->value >= 300 => 'care.warn_glucose_high',
            default => null,
        };
    }
}
