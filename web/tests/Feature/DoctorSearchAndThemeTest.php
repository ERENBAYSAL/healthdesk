<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DoctorSearchAndThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
        $this->withSession(['locale' => 'tr']);
    }

    private function names(array $query): array
    {
        return $this->get(route('doctors.index', $query))->assertOk()->viewData('doctors')->map(fn ($d) => $d->user->name)->all();
    }

    public function test_search_ignores_case_and_turkish_letters(): void
    {
        foreach (['aslı', 'ASLI', 'asli', 'Aslı Erdem', 'erdem aslı'] as $search) {
            $this->assertSame(['Dr. Aslı Erdem'], $this->names(['search' => $search]), $search);
        }

        $this->assertSame(['Dr. Elif Çelik'], $this->names(['search' => 'çelik']));
        $this->assertSame(['Dr. İrem Sezer'], $this->names(['search' => 'irem']));
        $this->assertCount(2, $this->names(['search' => 'GÖZ']));
        $this->assertCount(4, $this->names(['search' => 'dahiliye']));
    }

    public function test_search_understands_the_translated_specialty_and_odd_input(): void
    {
        $this->withSession(['locale' => 'en']);
        $this->assertContains('Dr. Ayşe Yılmaz', $this->names(['search' => __('specialties.Kardiyoloji', [], 'en')]));
        $this->assertCount(20, $this->names(['search' => ['x']]));
        $this->assertSame([], $this->names(['search' => '%']));
    }

    public function test_an_empty_result_repeats_the_search_and_offers_all_doctors(): void
    {
        $this->get(route('doctors.index', ['search' => '<b>yok</b>']))->assertOk()
            ->assertSee('<b>yok</b>')
            ->assertDontSee('<b>yok</b>', false)
            ->assertSee(__('doctors.show_all', [], 'tr'));
    }

    public function test_every_demo_doctor_has_a_bio_and_a_picture(): void
    {
        foreach (Doctor::with('user')->get() as $doctor) {
            $this->assertGreaterThan(60, mb_strlen((string) $doctor->bio), $doctor->user->name);
            $this->assertNotNull($doctor->photo_url, $doctor->user->name);
        }
    }

    public function test_department_counts_are_real_and_varied(): void
    {
        $counts = $this->get('/')->assertOk()->viewData('specialties')->pluck('doctor_count', 'specialty');

        $this->assertSame(4, (int) $counts['Dahiliye']);
        $this->assertSame(3, (int) $counts['Çocuk Sağlığı ve Hastalıkları']);
        $this->assertSame(1, (int) $counts['Üroloji']);
        $this->assertSame(Doctor::count(), (int) $counts->sum());
    }

    public function test_the_theme_can_be_switched_on_public_guest_and_panel_pages(): void
    {
        foreach (['/', route('doctors.index'), route('login')] as $url) {
            $this->get($url)->assertOk()->assertSee('data-theme-toggle', false)->assertSee(__('nav.theme_toggle', [], 'tr'));
        }

        $this->actingAs(User::where('email', 'ahmet.yildirim@healthdesk.test')->firstOrFail())
            ->get(route('dashboard'))->assertOk()->assertSee('data-theme-toggle', false);
    }
}
