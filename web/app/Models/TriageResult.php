<?php

namespace App\Models;

use App\Observers\TriageResultObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Lang;

#[ObservedBy(TriageResultObserver::class)]
class TriageResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'category_key',
        'category_label',
        'specialty',
        'urgency_level',
        'duration',
        'severity',
        'answers',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
        ];
    }

    /** Kategori adi gosterim dilinde cevrilir; kayitli etiket (kayit anindaki dil) yalnizca ceviri yoksa kullanilir. */
    public function getCategoryNameAttribute(): string
    {
        $key = 'triage.categories.' . $this->category_key . '.label';

        return Lang::has($key) ? __($key) : (string) $this->category_label;
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
