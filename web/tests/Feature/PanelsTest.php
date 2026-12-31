<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Icons;
use App\Support\Illustrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PanelsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const STAR = 'M12 2l3.09 6.26L22 9.27';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function patientUser(): User
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        return $user;
    }

    public function test_a_patient_without_appointments_sees_the_empty_state_with_its_illustration(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->patientUser())->get(route('dashboard'))->assertOk()
            ->assertSee(__('dashboard.no_appointments'))
            ->assertSee((string) Illustrations::url('empty-appointments'), false);
    }

    public function test_the_patient_panel_links_to_every_tool_including_the_calculators(): void
    {
        $html = $this->withSession(['locale' => 'tr'])->actingAs($this->patientUser())->get(route('dashboard'))->assertOk()->getContent();

        foreach (['appointments.book', 'patient.profile.show', 'triage.create', 'doctors.index', 'health-tools'] as $name) {
            $this->assertStringContainsString(route($name), $html, $name);
        }
    }

    public function test_the_doctor_panel_shows_the_stats_the_quick_actions_and_the_next_appointment(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = User::factory()->create(['role' => 'patient', 'name' => 'Hasta Siradaki']);
        $this->makeAppointment($this->makePatient($patientUser), $doctor, 'confirmed');

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('dashboard'))->assertOk()
            ->assertSee(__('dashboard.stat_today'))
            ->assertSee(__('dashboard.stat_week'))
            ->assertSee(__('dashboard.stat_total_patients'))
            ->assertSee(__('dashboard.stat_completion_rate'))
            ->assertSee(__('dashboard.stat_next_appointment'))
            ->assertSee('Hasta Siradaki')
            ->assertSee(route('health-tools'), false)
            ->assertSee(route('doctor.calendar'), false);
    }

    public function test_the_admin_panel_keeps_its_links_and_numbers_without_stars(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))->assertOk()
            ->assertSee(route('admin.patients'), false)
            ->assertSee(route('admin.doctors'), false)
            ->assertSee(route('admin.appointments'), false)
            ->assertSee(__('admin.monthly_revenue'))
            ->assertSee(__('admin.appointments_chart_title'))
            ->assertDontSee(self::STAR, false);
    }

    public function test_the_empty_record_pages_show_the_small_illustration(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->patientUser())->get(route('medical-records'))->assertOk()
            ->assertSee(__('records.no_encounters'))
            ->assertSee((string) Illustrations::url('empty-records'), false);

        $docUser = $this->makeUser('doctor');
        $this->makeDoctor($docUser);

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('doctor.records'))->assertOk()
            ->assertSee(__('clinical.no_records'))
            ->assertSee((string) Illustrations::url('empty-records'), false);
    }

    public function test_the_empty_state_component_renders_the_message_and_respects_the_size(): void
    {
        $small = Blade::render('<x-empty-state image="empty-records" size="sm" message="Merhaba dunya" />');
        $plain = Blade::render('<x-empty-state message="Gorselsiz" />');

        $this->assertStringContainsString('Merhaba dunya', $small);
        $this->assertStringContainsString('w-20', $small);
        $this->assertStringContainsString('<img', $small);
        $this->assertStringContainsString('Gorselsiz', $plain);
        $this->assertStringNotContainsString('<img', $plain);
    }

    public function test_the_stat_card_is_a_link_only_when_it_has_an_address(): void
    {
        $link = Blade::render('<x-stat-card label="Etiket" value="42" href="/hedef" />');
        $box = Blade::render('<x-stat-card label="Etiket" value="42" />');

        $this->assertStringContainsString('<a ', $link);
        $this->assertStringContainsString('href="/hedef"', $link);
        $this->assertStringContainsString('42', $link);
        $this->assertStringNotContainsString('<a ', $box);
        $this->assertStringContainsString('Etiket', $box);
    }

    public function test_the_icon_helper_returns_an_svg_and_falls_back_for_unknown_names(): void
    {
        $known = (string) Icons::svg('calendar', 'w-5 h-5');
        $unknown = (string) Icons::svg('does-not-exist');

        $this->assertStringStartsWith('<svg', $known);
        $this->assertStringContainsString('w-5 h-5', $known);
        $this->assertStringContainsString('<path', $unknown);
    }

    public function test_each_patient_tab_without_rows_gets_its_own_empty_state(): void
    {
        $image = (string) Illustrations::url('empty-appointments');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $html = fn (User $user) => $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        // Yalnizca yaklasan randevu var: yalnizca "gecmis" sekmesi bostur.
        $onlyUpcoming = $this->patientUser();
        $this->makeAppointment($onlyUpcoming->patient, $doctor, 'confirmed');
        $this->assertSame(1, substr_count($html($onlyUpcoming), $image));

        // Yalnizca gecmis (tamamlanmis) randevu var: yalnizca "yaklasan" sekmesi bostur.
        $onlyPast = $this->patientUser();
        $this->makeAppointment($onlyPast->patient, $doctor, 'completed');
        $this->assertSame(1, substr_count($html($onlyPast), $image));

        // Ikisi de dolu: hicbir bos durum cizilmez.
        $this->makeAppointment($onlyUpcoming->patient, $doctor, 'completed');
        $this->assertSame(0, substr_count($html($onlyUpcoming), $image));
    }
}
