<?php

namespace App\Models;

use App\Casts\HealthText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** Hastanin ilac saatleri. Receteden eklense de saatleri hasta kendisi onaylar. */
class MedicationPlan extends Model
{
    protected $fillable = ['patient_id', 'prescription_item_id', 'name', 'dosage', 'times', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return [
            'name' => HealthText::class,
            'dosage' => HealthText::class,
            'times' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return HasMany<MedicationDose, $this> */
    public function doses(): HasMany
    {
        return $this->hasMany(MedicationDose::class);
    }

    public function scopeActiveOn(Builder $query, Carbon $day): void
    {
        $query->whereDate('starts_on', '<=', $day)
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day));
    }
}
