<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Lang;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminPaginationTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    /** @return list<Patient> */
    private function patients(int $count, string $prefix = 'Hasta'): array
    {
        $made = [];

        for ($i = 1; $i <= $count; $i++) {
            $made[] = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => "{$prefix} {$i}"]));
        }

        return $made;
    }

    public function test_the_patient_list_is_paginated_and_the_next_link_keeps_the_search(): void
    {
        $this->patients(30, 'Zeynep');
        $admin = $this->makeUser('admin');

        $first = $this->actingAs($admin)->get(route('admin.patients', ['search' => 'Zeynep']))
            ->assertOk()
            ->assertViewHas('patients', fn ($p) => $p instanceof LengthAwarePaginator && $p->count() === 24 && $p->total() === 30);

        $this->assertMatchesRegularExpression('/href="[^"]*search=Zeynep[^"]*page=2[^"]*"/', $first->getContent());

        $this->get(route('admin.patients', ['search' => 'Zeynep', 'page' => 2]))
            ->assertViewHas('patients', fn ($p) => $p->count() === 6);
    }

    public function test_no_patient_appears_twice_across_pages_and_deleted_ones_are_excluded(): void
    {
        $made = $this->patients(30);
        $admin = $this->makeUser('admin');
        $ids = [];

        foreach ([1, 2] as $page) {
            $this->actingAs($admin)->get(route('admin.patients', ['page' => $page]))
                ->assertViewHas('patients', function ($p) use (&$ids) {
                    $ids = array_merge($ids, $p->pluck('id')->all());

                    return true;
                });
        }

        $this->assertCount(30, array_unique($ids));

        $made[0]->delete();
        $this->get(route('admin.patients'))->assertViewHas('patients', fn ($p) => $p->total() === 29);
    }

    public function test_the_appointment_list_is_paginated_and_can_filter_no_shows(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));

        for ($i = 0; $i < 27; $i++) {
            $this->makeAppointment($patient, $doctor, $i < 3 ? 'no_show' : 'confirmed');
        }

        $this->actingAs($admin)->get(route('admin.appointments'))
            ->assertOk()
            ->assertViewHas('appointments', fn ($a) => $a->count() === 25 && $a->total() === 27)
            ->assertSee('<option value="no_show"', false);

        $this->get(route('admin.appointments', ['status' => 'no_show']))
            ->assertViewHas('appointments', fn ($a) => $a->total() === 3);
    }

    public function test_a_page_number_past_the_end_does_not_error(): void
    {
        $this->patients(3);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get(route('admin.patients', ['page' => 99]))->assertOk();
        $this->get(route('admin.appointments', ['page' => 99]))->assertOk();
    }

    public function test_the_pager_labels_exist_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach (['admin.pager_prev', 'admin.pager_next'] as $key) {
                if (! Lang::hasForLocale($key, $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
