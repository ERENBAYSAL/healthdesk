<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PdfExportTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const ROUTES = [
        'admin.patients.export-pdf',
        'admin.doctors.export-pdf',
        'admin.appointments.export-pdf',
        'admin.payments.export-pdf',
    ];

    /** @var array<string, mixed>|null */
    private ?array $captured = null;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
        $this->captured = null;

        View::composer('pdf.table', function ($view) {
            $this->captured = $view->getData();
        });
    }

    /** @return list<list<string>> */
    private function rows(string $route, array $query = []): array
    {
        $this->actingAs($this->makeUser('admin'))->get(route($route, $query))->assertOk();

        return $this->captured['rows'] ?? [];
    }

    public function test_admins_download_a_real_pdf_from_every_export(): void
    {
        $admin = $this->makeUser('admin');

        foreach (self::ROUTES as $route) {
            $response = $this->actingAs($admin)->get(route($route))->assertOk();

            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'), $route);
            $this->assertStringStartsWith('%PDF', (string) $response->getContent(), $route);
            $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'), $route);
        }
    }

    public function test_guests_patients_and_doctors_cannot_use_the_exports(): void
    {
        foreach (self::ROUTES as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        foreach (['patient', 'doctor'] as $role) {
            $this->actingAs($this->makeUser($role));

            foreach (self::ROUTES as $route) {
                $this->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_the_patient_export_applies_the_search(): void
    {
        foreach (['Ayse Test', 'Mehmet Test', 'Zeynep Baska'] as $name) {
            $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => $name]));
        }

        $this->assertCount(3, $this->rows('admin.patients.export-pdf'));

        $names = array_column($this->rows('admin.patients.export-pdf', ['search' => 'Test']), 0);
        sort($names);

        $this->assertSame(['Ayse Test', 'Mehmet Test'], $names);
    }

    public function test_the_doctor_export_applies_the_search_and_translates_the_specialty(): void
    {
        $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Bir']), 'Nöroloji');
        $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Iki']), 'Dahiliye');

        $rows = $this->rows('admin.doctors.export-pdf', ['search' => 'Nöroloji']);

        $this->assertCount(1, $rows);
        $this->assertSame('Dr. Bir', $rows[0][0]);
        $this->assertSame(__('specialties.Nöroloji'), $rows[0][2]);
    }

    public function test_the_appointment_export_combines_status_and_search(): void
    {
        $alfa = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Alfa']));
        $beta = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Beta']), 'Dahiliye');
        $patient = $this->makePatient($this->makeUser('patient'));
        $this->makeAppointment($patient, $alfa, 'completed');
        $this->makeAppointment($patient, $beta, 'confirmed');

        $this->assertCount(2, $this->rows('admin.appointments.export-pdf'));
        $this->assertCount(1, $this->rows('admin.appointments.export-pdf', ['status' => 'completed']));
        $this->assertCount(1, $this->rows('admin.appointments.export-pdf', ['status' => 'completed', 'search' => 'Alfa']));
        $this->assertCount(0, $this->rows('admin.appointments.export-pdf', ['status' => 'completed', 'search' => 'Beta']));
    }

    public function test_the_payment_export_lists_only_paid_invoices_and_applies_the_search(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $one = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Odeyen Bir']));
        $two = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Odeyen Iki']));

        foreach ([[$one, 'paid'], [$two, 'paid'], [$one, 'unpaid']] as [$patient, $status]) {
            $appointment = $this->makeAppointment($patient, $doctor, 'completed');
            $paid = $status === 'paid';

            Invoice::create([
                'appointment_id' => $appointment->id,
                'amount' => 450,
                'sgk_covered_amount' => 0,
                'patient_payable_amount' => 450,
                'status' => $status,
                'card_last_four' => $paid ? '4242' : null,
                'paid_at' => $paid ? now() : null,
            ]);
        }

        $this->assertCount(2, $this->rows('admin.payments.export-pdf'));

        $rows = $this->rows('admin.payments.export-pdf', ['search' => 'Bir']);

        $this->assertCount(1, $rows);
        $this->assertSame('Odeyen Bir', $rows[0][0]);
        $this->assertSame('•••• 4242', $rows[0][5]);
    }

    public function test_arabic_chinese_and_japanese_fall_back_to_english_headings(): void
    {
        $admin = $this->makeUser('admin');

        foreach (['ar', 'zh', 'ja'] as $locale) {
            $this->withSession(['locale' => $locale])->actingAs($admin)->get(route('admin.patients.export-pdf'))->assertOk();
            $this->assertSame(trans('admin.name', [], 'en'), $this->captured['headings'][0], $locale);
        }

        $this->withSession(['locale' => 'de'])->actingAs($admin)->get(route('admin.patients.export-pdf'))->assertOk();
        $this->assertSame(trans('admin.name', [], 'de'), $this->captured['headings'][0]);
    }

    public function test_the_row_limit_is_enforced_and_reported(): void
    {
        config(['exports.max_rows' => 2]);

        foreach (['A', 'B', 'C'] as $letter) {
            $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => "Hasta {$letter}"]));
        }

        $this->actingAs($this->makeUser('admin'))->get(route('admin.patients.export-pdf'))->assertOk();

        $this->assertSame(2, $this->captured['shown']);
        $this->assertSame(3, $this->captured['total']);
        $this->assertCount(2, $this->captured['rows']);
    }

    public function test_an_empty_list_still_produces_a_pdf(): void
    {
        $response = $this->actingAs($this->makeUser('admin'))->get(route('admin.patients.export-pdf'))->assertOk();

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertSame(0, $this->captured['total']);
    }

    public function test_the_list_pages_show_the_pdf_button(): void
    {
        $admin = $this->makeUser('admin');

        foreach ([
            'admin.patients' => 'admin.patients.export-pdf',
            'admin.doctors' => 'admin.doctors.export-pdf',
            'admin.appointments' => 'admin.appointments.export-pdf',
            'admin.payments' => 'admin.payments.export-pdf',
        ] as $page => $pdfRoute) {
            $this->actingAs($admin)->get(route($page))->assertOk()->assertSee(route($pdfRoute), false);
        }
    }

    public function test_the_pdf_labels_exist_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach (['export_pdf', 'pdf_generated', 'pdf_records', 'pdf_filter', 'pdf_truncated'] as $key) {
                if (! Lang::hasForLocale("admin.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
