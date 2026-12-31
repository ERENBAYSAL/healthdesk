<?php

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\TimeOff;
use App\Models\User;

return [
    // Denetim kaydina alinan modeller ve olaylari. 'key' kayit turunun kisa adidir (ceviri: audit.subject_<key>).
    'models' => [
        Appointment::class => ['key' => 'appointment', 'events' => ['created', 'updated', 'deleted']],
        Prescription::class => ['key' => 'prescription', 'events' => ['created', 'deleted']],
        Invoice::class => ['key' => 'invoice', 'events' => ['created', 'updated', 'deleted']],
        LabResult::class => ['key' => 'lab_result', 'events' => ['created', 'deleted']],
        Encounter::class => ['key' => 'encounter', 'events' => ['created', 'updated']],
        User::class => ['key' => 'user', 'events' => ['updated', 'deleted', 'restored']],
        Patient::class => ['key' => 'patient', 'events' => ['deleted', 'restored']],
        Doctor::class => ['key' => 'doctor', 'events' => ['created', 'updated', 'deleted', 'restored']],
        TimeOff::class => ['key' => 'time_off', 'events' => ['created', 'deleted']],
    ],

    // Eski ve yeni degeri kaydedilen alanlar. Digerlerinde yalnizca alan adi kaydedilir;
    // tani, ilac, sifre gibi icerik denetim kaydina hic girmez.
    'value_fields' => ['status', 'scheduled_at', 'role', 'consultation_fee'],

    // Degisse bile kayda alinmayan alanlar.
    'ignored_fields' => ['created_at', 'updated_at', 'remember_token', 'reminder_sent', 'attendance_asked_at', 'attendance_confirmed_at', 'file_path', 'file_original_name'],
];
