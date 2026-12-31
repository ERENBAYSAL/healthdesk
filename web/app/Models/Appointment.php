<?php

namespace App\Models;

use App\Observers\AppointmentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(AppointmentObserver::class)]
class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'scheduled_at',
        'status',
        'reminder_sent',
    ];

    protected $hidden = ['attendance_asked_at'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'attendance_confirmed_at' => 'datetime',
            'attendance_asked_at' => 'datetime',
        ];
    }

    // Recete, tetkik ve fatura yalnizca devam eden ya da tamamlanmis randevu icin yazilabilir.
    public const RECORD_STATUSES = ['confirmed', 'completed'];

    public function acceptsClinicalRecords(): bool
    {
        return in_array($this->status, self::RECORD_STATUSES, true);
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

    /** @return HasOne<Prescription, $this> */
    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    /** @return HasOne<Invoice, $this> */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
