<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeOff extends Model
{
    protected $table = 'time_offs';

    protected $fillable = ['doctor_id', 'starts_on', 'ends_on', 'reason'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    /** Gunu o doktorun izni ya da tum klinik tatili kapsiyorsa kaydi dondurur (klinik tatili onceliklidir). */
    public static function covering(?int $doctorId, CarbonInterface $at): ?self
    {
        $date = $at->toDateString();

        return static::query()
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->where(function ($query) use ($doctorId) {
                $query->whereNull('doctor_id');
                if ($doctorId !== null) {
                    $query->orWhere('doctor_id', $doctorId);
                }
            })
            ->orderByRaw('doctor_id is null desc')
            ->first();
    }

    /** @return array<string, list<string>> 'all' => klinik tatil gunleri, '<doktor id>' => o doktorun izin gunleri */
    public static function offDatesBetween(CarbonInterface $from, CarbonInterface $to): array
    {
        $result = ['all' => []];

        $records = static::query()
            ->whereDate('ends_on', '>=', $from->toDateString())
            ->whereDate('starts_on', '<=', $to->toDateString())
            ->get();

        foreach ($records as $record) {
            $day = $record->starts_on->copy()->max($from->copy()->startOfDay());
            $last = $record->ends_on->copy()->min($to->copy()->startOfDay());
            $key = $record->doctor_id === null ? 'all' : (string) $record->doctor_id;

            while ($day->lte($last)) {
                $result[$key][] = $day->toDateString();
                $day = $day->copy()->addDay();
            }
        }

        return array_map(fn ($dates) => array_values(array_unique($dates)), $result);
    }
}
