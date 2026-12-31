<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationDose extends Model
{
    protected $fillable = ['medication_plan_id', 'due_at', 'taken_at', 'reminded_at'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'taken_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    /** @return BelongsTo<MedicationPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MedicationPlan::class, 'medication_plan_id');
    }
}
