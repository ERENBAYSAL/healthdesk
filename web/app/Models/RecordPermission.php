<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecordPermission extends Model
{
    protected $fillable = ['patient_id', 'doctor_id', 'allowed'];

    protected function casts(): array
    {
        return ['allowed' => 'boolean'];
    }
}
