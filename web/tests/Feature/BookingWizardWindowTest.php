<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingWizardWindowTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_page_embeds_only_the_next_fifteen_days_of_active_bookings(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));

        $make = fn (int $days, int $hour, string $status = 'confirmed') => Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDays($days)->setTime($hour, 0),
            'status' => $status,
        ]);

        $near = $make(3, 10);
        $edge = $make(14, 11);
        $far = $make(20, 12);
        $cancelled = $make(4, 15, 'cancelled');

        $html = $this->withSession(['locale' => 'tr'])->actingAs($patientUser)->get(route('appointments.book'))
            ->assertOk()->getContent();

        $stamp = fn (Appointment $a) => $a->scheduled_at->format('Y-m-d H:i');

        $this->assertStringContainsString($stamp($near), $html);
        $this->assertStringContainsString($stamp($edge), $html);
        $this->assertStringNotContainsString($stamp($far), $html, '15 gunden uzak randevu sayfaya gomulmemeli');
        $this->assertStringNotContainsString($stamp($cancelled), $html, 'Iptal edilmis randevu gomulmemeli');
    }

    public function test_the_wizard_still_lists_doctors_without_any_upcoming_bookings(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Bos Takvim']));

        $this->withSession(['locale' => 'tr'])->actingAs($patientUser)->get(route('appointments.book'))
            ->assertOk()
            ->assertSee('Dr. Bos Takvim');

        $this->assertNotNull($doctor->id);
    }
}
