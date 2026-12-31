<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\TemporaryPassword;
use App\Models\TimeOff;
use App\Models\User;
use App\Support\ArabicText;
use App\Support\PdfTheme;
use App\Support\TemporaryPasswords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminScreensTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const EXPORTS = ['patients', 'doctors', 'appointments', 'payments'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function patient(string $name, array $extra = []): Patient
    {
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => $name]));
        $patient->update($extra);

        return $patient;
    }

    private function sheet(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $content);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path, \ZipArchive::CHECKCONS));

        foreach (range(0, $zip->numFiles - 1) as $i) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromIndex($i)), $zip->getNameIndex($i));
        }

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        return $sheet;
    }

    public function test_a_new_password_set_by_the_admin_works_for_the_doctor(): void
    {
        $user = User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Yeni', 'email' => 'yeni@healthdesk.test', 'password' => Hash::make('EskiSifre1')]);
        $doctor = $this->makeDoctor($user);
        TemporaryPassword::create(['user_id' => $user->id, 'password_hash' => null, 'expires_at' => now(), 'used_at' => now()]);
        $form = ['name' => $user->name, 'email' => $user->email, 'specialty' => $doctor->specialty, 'form_key' => 'edit_doctor_' . $doctor->id];
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->patch(route('admin.doctors.update', $doctor), $form + ['new_password' => 'zayif'])->assertSessionHasErrors('new_password');
        $this->patch(route('admin.doctors.update', $doctor), $form + ['new_password' => ''])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('EskiSifre1', $user->fresh()->password));

        $this->patch(route('admin.doctors.update', $doctor), $form + ['new_password' => 'YeniSifre2027'])->assertSessionHasNoErrors();
        $this->assertFalse(TemporaryPasswords::mustChange($user));
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'EskiSifre1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'YeniSifre2027'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_the_doctor_cards_do_not_show_the_fee(): void
    {
        $this->makeDoctor($this->makeUser('doctor'))->update(['consultation_fee' => 777]);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.doctors'))->assertOk()->assertDontSee('777.00 ₺');
    }

    public function test_the_patient_filters_and_the_open_file(): void
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Dosya']));
        $booked = $this->patient('Randevulu Hasta', ['has_sgk' => true]);
        $this->patient('Bos Hasta', ['has_sgk' => false]);
        $visit = $this->makeAppointment($booked, $doctor, 'confirmed');
        $visit->update(['scheduled_at' => now()->addDays(3)]);
        Invoice::create(['appointment_id' => $visit->id, 'amount' => 450, 'sgk_covered_amount' => 100, 'patient_payable_amount' => 350, 'status' => 'unpaid']);
        $this->actingAs($this->makeUser('admin'));

        foreach (['booked' => ['Randevulu Hasta'], 'sgk' => ['Randevulu Hasta'], 'idle' => ['Bos Hasta'], 'uydurma' => ['Bos Hasta', 'Randevulu Hasta']] as $filter => $names) {
            $this->get(route('admin.patients', ['filter' => $filter]))->assertOk()
                ->assertViewHas('patients', fn ($patients) => $patients->map(fn ($p) => $p->user->name)->sort()->values()->all() === $names);
        }

        $this->get(route('admin.patients', ['filter' => 'booked']))->assertSee('Dr. Dosya')->assertSee('350 ₺');
        $this->get(route('admin.patients', ['search' => ['dizi'], 'filter' => ['dizi']]))->assertOk();
    }

    public function test_the_leave_calendar_gets_the_visits_and_days_off(): void
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Takvim']));
        $this->makeAppointment($this->patient('Biri'), $doctor, 'confirmed')->update(['scheduled_at' => now()->addDays(5)->setTime(10, 0)]);
        TimeOff::create(['doctor_id' => $doctor->id, 'starts_on' => today(), 'ends_on' => today()]);
        TimeOff::create(['doctor_id' => null, 'starts_on' => today()->addDays(9), 'ends_on' => today()->addDays(9), 'reason' => 'Bayram']);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.time-offs.index'))->assertOk()
            ->assertViewHas('calendar', fn (array $calendar) => $calendar['visits'][now()->addDays(5)->toDateString()][$doctor->id] === 1
                && $calendar['offs']->pluck('name')->all() === ['Takvim', 'Bayram'])
            ->assertViewHas('today', fn ($today) => $today->count() === 1)
            ->assertViewHas('next', fn ($next) => $next->reason === 'Bayram');
    }

    public function test_the_staff_page_counts_the_work_of_each_member(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Derya Danisma']);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->patient('Islem Hastasi');
        $this->actingAs($staff);
        $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->actingAs($this->makeUser('admin'))->get(route('admin.staff.index'))->assertOk()
            ->assertViewHas('team', fn ($team) => $team->all() === ['appointment' => 1])
            ->assertViewHas('month', fn ($month) => $month[$staff->id]['appointment'] === 1)
            ->assertSee('Islem Hastasi')
            ->assertDontSee('Danışmadaki ekip');
    }

    public function test_the_admin_can_update_a_staff_account_but_not_others_through_it(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $patient = $this->makeUser('patient');
        $form = ['name' => 'Yeni Ad', 'email' => 'YENI.AD@healthdesk.test', 'new_password' => 'YeniSifre2027'];

        $this->actingAs($patient)->patch(route('admin.staff.update', $staff), $form)->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->patch(route('admin.staff.update', $patient), $form)->assertNotFound();
        $this->patch(route('admin.staff.update', $staff), ['email' => $patient->email] + $form)->assertSessionHasErrors('email');
        $this->patch(route('admin.staff.update', $staff), $form)->assertRedirect(route('admin.staff.index'));

        $this->assertSame(['Yeni Ad', 'yeni.ad@healthdesk.test'], [$staff->fresh()->name, $staff->fresh()->email]);
        $this->assertTrue(Hash::check('YeniSifre2027', $staff->fresh()->password));
        $this->patch(route('admin.staff.update', $staff), ['new_password' => ''] + $form);
        $this->assertTrue(Hash::check('YeniSifre2027', $staff->fresh()->password));
    }

    public function test_every_list_downloads_as_a_valid_excel_file(): void
    {
        $this->actingAs($this->makeUser('admin'));

        foreach (self::EXPORTS as $type) {
            $response = $this->get(route("admin.{$type}.export-excel"))->assertOk();
            $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
            $this->sheet($response->getContent());
        }

        $this->actingAs($this->makeUser('doctor'));

        foreach (self::EXPORTS as $type) {
            $this->get(route("admin.{$type}.export-excel"))->assertForbidden();
            $this->get(route("admin.{$type}.export"))->assertForbidden();
        }
    }

    public function test_excel_keeps_formulas_as_text_and_totals_the_payments(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));

        foreach (['=SUM(1+1) & <b>', 'Ikinci Kisi'] as $name) {
            $visit = $this->makeAppointment($this->patient($name), $doctor, 'completed');
            Invoice::create(['appointment_id' => $visit->id, 'amount' => 450.5, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450.5, 'status' => 'paid', 'paid_at' => '2026-12-30 14:00:00']);
        }

        $sheet = $this->sheet($this->actingAs($this->makeUser('admin'))->get(route('admin.payments.export-excel'))->getContent());

        $this->assertStringContainsString('t="inlineStr"><is><t xml:space="preserve">=SUM(1+1) &amp; &lt;b&gt;</t>', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,C5:C6)</f><v>901</v>', $sheet);
        $this->assertStringContainsString('<v>46386.583333333</v>', $sheet);
    }

    public function test_pdf_text_uses_a_font_that_has_its_letters(): void
    {
        $this->assertSame('Şule Çığ', (string) PdfTheme::text('Şule Çığ'));
        $this->assertSame('Дмитрий', (string) PdfTheme::text('Дмитрий'));
        $this->assertStringContainsString('Noto CJK', (string) PdfTheme::text('田中 健一'));
        $this->assertStringContainsString('DejaVu Sans', (string) PdfTheme::text('أحمد'));
        $this->assertStringContainsString('&lt;b&gt;', (string) PdfTheme::text('<b>'));

        // Bitisik bicimler, sagdan sola: once son harf gelir.
        $this->assertSame('ﻦﺴﺤﻟﺍ ﺪﻤﺣﺃ', ArabicText::visual('أحمد الحسن'));

        $this->patient('田中 健一');
        $pdf = $this->actingAs($this->makeUser('admin'))->get(route('admin.patients.export-pdf'))->assertOk()->getContent();
        $this->assertStringContainsString('NotoSansCJK', $pdf);
    }
}
