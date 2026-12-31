<?php

namespace App\Models;

use App\Casts\HealthText;
use App\Support\FamilyAccounts;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'guardian_id',
        'tc_no',
        'birth_date',
        'phone',
        'address',
        'gender',
        'blood_type',
        'chronic_conditions',
        'past_surgeries',
        'family_history',
        'current_medications',
        'height_cm',
        'weight_kg',
        'emergency_contact_name',
        'emergency_contact_phone',
        'organ_donor',
        'reminder_preference',
        'has_sgk',
    ];

    private const PROFILE_FIELDS = [
        'tc_no' => 'tc_no', 'birth_date' => 'birth_date', 'phone' => 'phone', 'address' => 'address', 'gender' => 'gender', 'blood_type' => 'blood_type',
        'height_cm' => 'height', 'weight_kg' => 'weight', 'chronic_conditions' => 'chronic_conditions', 'current_medications' => 'current_medications',
        'emergency_contact_name' => 'emergency_contact_name', 'emergency_contact_phone' => 'emergency_contact_phone',
    ];

    protected $attributes = ['share_by_default' => true];

    protected function casts(): array
    {
        return [
            'chronic_conditions' => HealthText::class,
            'past_surgeries' => HealthText::class,
            'family_history' => HealthText::class,
            'current_medications' => HealthText::class,
            'organ_donor' => 'boolean',
            'has_sgk' => 'boolean',
            'share_by_default' => 'boolean',
        ];
    }

    /**
     * Kan grubu tek bicimde durur (A+); eskiden "A Rh+" yazilmis kayitlar da ayni okunur.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function bloodType(): Attribute
    {
        $short = fn (?string $value) => $value === null ? null : str_replace(' Rh', '', $value);

        return Attribute::make(get: $short, set: $short);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Listelerde gosterilen son gelis ve siradaki randevu (last_visit, next_visit). */
    public function scopeWithVisitDates($query)
    {
        return $query
            ->withMax(['appointments as last_visit' => fn ($visits) => $visits->where('status', 'completed')], 'scheduled_at')
            ->withMin(['appointments as next_visit' => fn ($visits) => $visits->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now())], 'scheduled_at');
    }

    /** @return array{all: int, week: int, sgk: int} */
    public static function totals(): array
    {
        return [
            'all' => self::count(),
            'week' => self::where('created_at', '>=', now()->startOfWeek())->count(),
            'sgk' => self::where('has_sgk', true)->count(),
        ];
    }

    /** Cocuk kaydinda veli; eriskinde bos. */
    /** @return BelongsTo<Patient, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(self::class, 'guardian_id');
    }

    /** @return HasMany<Patient, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'guardian_id');
    }

    public function isMinor(): bool
    {
        return $this->guardian_id !== null && Carbon::parse($this->birth_date)->age < FamilyAccounts::ADULT_AGE;
    }

    /** Bildirim ve e-postanin gidecegi kisi: cocuk icin velisi. */
    public function contactUser(): ?User
    {
        return $this->guardian_id !== null ? $this->guardian?->user : $this->user;
    }

    /** Listelerde e-posta yerine gosterilen iletisim bilgisi: cocukta velinin adi. */
    public function contactLabel(): string
    {
        return $this->guardian_id !== null
            ? __('care.guardian_is', ['name' => $this->guardian?->user->name ?? '—'])
            : (string) $this->user?->email;
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasMany<LabResult, $this> */
    public function labResults(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }

    /** @return HasMany<WaitlistEntry, $this> */
    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    /** @return HasMany<TriageResult, $this> */
    public function triageResults(): HasMany
    {
        return $this->hasMany(TriageResult::class);
    }

    /** Saglik profilinde hastanin doldurabilecegi alanlarin yuzde kaci dolu. */
    public function profileCompletion(): int
    {
        return (int) round((1 - count($this->missingFields()) / count(self::PROFILE_FIELDS)) * 100);
    }

    /** @return list<string> bos alanlarin ceviri anahtarlari (patient.*) */
    public function missingFields(): array
    {
        return array_values(array_filter(self::PROFILE_FIELDS, fn (string $key, string $field) => blank($this->{$field}), ARRAY_FILTER_USE_BOTH));
    }
}
