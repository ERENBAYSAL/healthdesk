<?php

namespace Tests\Concerns;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

trait CreatesClinicData
{
    private int $clinicSeq = 0;

    protected function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function makePatient(User $user): Patient
    {
        $this->clinicSeq++;
        $data = [
            'user_id' => $user->id,
            'tc_no' => (string) (30000000000 + $this->clinicSeq),
            'birth_date' => '1990-01-01',
            'phone' => '5550000000',
            'organ_donor' => false,
            'has_sgk' => false,
        ];
        $col = collect(Schema::getColumns('patients'))->firstWhere('name', 'reminder_preference');
        if ($col && ! $col['nullable'] && ($col['default'] ?? null) === null) {
            $data['reminder_preference'] = 'email';
        }

        return Patient::create($data);
    }

    protected function makeDoctor(User $user, string $specialty = 'Kardiyoloji'): Doctor
    {
        return Doctor::create(['user_id' => $user->id, 'specialty' => $specialty]);
    }

    protected function makeAppointment(Patient $patient, Doctor $doctor, string $status = 'confirmed'): Appointment
    {
        $this->clinicSeq++;

        return Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDays(2)->setTime(10, 0)->addMinutes(30 * $this->clinicSeq),
            'status' => $status,
        ]);
    }
}
