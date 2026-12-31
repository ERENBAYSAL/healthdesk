<?php

namespace App\Models;

use App\Casts\HealthText;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Encounter extends Model
{
    /** Ilk kayittan sonra notun duzenlenebilecegi saat. */
    public const EDIT_HOURS = 24;

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_id',
        'chief_complaint',
        'findings',
        'diagnosis',
        'plan',
    ];

    protected function casts(): array
    {
        return [
            'chief_complaint' => HealthText::class,
            'findings' => HealthText::class,
            'diagnosis' => HealthText::class,
            'plan' => HealthText::class,
        ];
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    public function editableUntil(): CarbonInterface
    {
        return $this->created_at->copy()->addHours(self::EDIT_HOURS);
    }

    public function isEditable(): bool
    {
        return $this->editableUntil()->isFuture();
    }
}
