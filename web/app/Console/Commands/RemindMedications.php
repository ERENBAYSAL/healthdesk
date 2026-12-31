<?php

namespace App\Console\Commands;

use App\Models\MedicationDose;
use App\Models\MedicationPlan;
use App\Support\Notify;
use Illuminate\Console\Command;

class RemindMedications extends Command
{
    /** Zamanlayici kapaliyken birikmis eski saatler icin bildirim yagmasin. */
    private const WINDOW_MINUTES = 60;

    protected $signature = 'medications:remind';

    protected $description = 'Saati gelen ilaçlar için uygulama içi hatırlatma gönderir';

    public function handle(): int
    {
        $sent = 0;

        foreach (MedicationPlan::activeOn(today())->with('patient.user', 'patient.guardian.user')->lazyById() as $plan) {
            foreach ($plan->times as $time) {
                $due = today()->setTimeFromTimeString($time);

                if ($due->isFuture() || $due->lt(now()->subMinutes(self::WINDOW_MINUTES)) || $due->lt($plan->created_at)) {
                    continue;
                }

                $dose = MedicationDose::firstOrNew(['medication_plan_id' => $plan->id, 'due_at' => $due]);

                if ($dose->taken_at || $dose->reminded_at) {
                    continue;
                }

                Notify::patient($plan->patient, 'medicine_due', ['name' => $plan->name, 'time' => $time], 'medications');
                $dose->fill(['reminded_at' => now()])->save();
                $sent++;
            }
        }

        $this->info("Gonderilen hatirlatma: {$sent}");

        return self::SUCCESS;
    }
}
