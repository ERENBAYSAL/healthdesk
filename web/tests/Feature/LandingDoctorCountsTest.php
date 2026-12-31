<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Support\Specialties;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LandingDoctorCountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
        app()->setLocale('tr');
    }

    public function test_the_cards_show_the_configured_display_counts(): void
    {
        config(['landing.doctor_counts' => ['Dahiliye' => 6, 'Kardiyoloji' => 4]]);
        $html = $this->withSession(['locale' => 'tr'])->get('/')->assertOk()->getContent();

        foreach (array_unique(array_values(config('landing.doctor_counts'))) as $count) {
            $this->assertStringContainsString(__('booking.doctors_count', ['count' => $count]), $html, "{$count} doktor yazisi");
        }
    }

    public function test_the_display_count_never_drops_below_the_real_number(): void
    {
        config(['landing.doctor_counts' => ['Kardiyoloji' => 0]]);

        $row = $this->get('/')->assertOk()->viewData('specialties')->firstWhere('specialty', 'Kardiyoloji');

        $this->assertSame(2, (int) $row->doctor_count);
    }

    public function test_without_any_configuration_only_the_real_counts_are_shown(): void
    {
        config(['landing.doctor_counts' => []]);

        $counts = $this->get('/')->assertOk()->viewData('specialties')->pluck('doctor_count')->map(fn ($c) => (int) $c)->unique()->values()->all();

        $this->assertSame([4, 3, 2, 1], $counts);
    }

    public function test_the_cards_are_ordered_by_the_displayed_count(): void
    {
        config(['landing.doctor_counts' => ['Dahiliye' => 6, 'Kardiyoloji' => 4]]);
        $counts = $this->get('/')->assertOk()->viewData('specialties')->pluck('doctor_count')->map(fn ($c) => (int) $c)->all();
        $sorted = $counts;
        rsort($sorted);

        $this->assertSame($sorted, $counts);
        $this->assertGreaterThan(1, count(array_unique($counts)), 'Tum bolumlerde ayni sayi gorunuyor');
    }

    public function test_by_default_only_real_counts_are_shown_and_every_specialty_has_a_demo_doctor(): void
    {
        $this->assertSame([], config('landing.doctor_counts'));

        $rows = $this->get('/')->assertOk()->viewData('specialties');

        $this->assertEqualsCanonicalizing(Specialties::keys(), $rows->pluck('specialty')->all());
        $this->assertSame(Doctor::count(), (int) $rows->sum('doctor_count'));
    }
}
