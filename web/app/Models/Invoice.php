<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    const SGK_COVERAGE_RATE = 0.70;

    const SGK_MAX_COVERAGE = 1000.00;

    protected $fillable = [
        'appointment_id',
        'amount',
        'sgk_covered_amount',
        'patient_payable_amount',
        'status',
        'card_last_four',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** Elle "odendi" isaretleme; SGK payi, kart ve vezne odemelerindeki gibi tahsilat anina gore yeniden hesaplanir. */
    public function markAsPaid(): void
    {
        // Iliski modele yuklenmez; aksi halde hasta bilgisi API yanitina da eklenirdi.
        $hasSgk = (bool) $this->appointment()->with('patient')->first()?->patient?->has_sgk;
        $split = self::calculateSgkSplit((float) $this->amount, $hasSgk);

        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
            'sgk_covered_amount' => $split['covered'],
            'patient_payable_amount' => $split['payable'],
        ]);
    }

    public static function calculateSgkSplit(float $amount, bool $hasSgk): array
    {
        if (! $hasSgk) {
            return ['covered' => 0, 'payable' => $amount];
        }

        $covered = min($amount * self::SGK_COVERAGE_RATE, self::SGK_MAX_COVERAGE);
        $payable = round($amount - $covered, 2);

        return ['covered' => round($covered, 2), 'payable' => $payable];
    }
}
