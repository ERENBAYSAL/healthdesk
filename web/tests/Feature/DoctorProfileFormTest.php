<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorProfileFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_offers_the_known_specialties(): void
    {
        $user = User::factory()->create(['role' => 'doctor']);

        $this->actingAs($user)->get(route('doctor.profile.create'))
            ->assertOk()
            ->assertSee('<select id="specialty"', false)
            ->assertSee('value="Kardiyoloji"', false)
            ->assertDontSee('specialty) }}', false);
    }

    public function test_profile_page_modal_preselects_the_current_specialty(): void
    {
        $user = User::factory()->create(['role' => 'doctor']);
        Doctor::create(['user_id' => $user->id, 'specialty' => 'Nöroloji']);

        $this->actingAs($user->fresh())->get(route('doctor.profile.show'))
            ->assertOk()
            ->assertSee('<select id="specialty"', false)
            ->assertSee('value="Nöroloji" selected', false)
            ->assertDontSee('</select>specialty', false)
            ->assertDontSee('specialty) }}', false);
    }

    public function test_edit_page_preselects_the_current_specialty(): void
    {
        $user = User::factory()->create(['role' => 'doctor']);
        Doctor::create(['user_id' => $user->id, 'specialty' => 'Dahiliye']);

        $this->actingAs($user->fresh())->get(route('doctor.profile.edit'))
            ->assertOk()
            ->assertSee('<select id="specialty"', false)
            ->assertSee('value="Dahiliye" selected', false)
            ->assertDontSee('</select>specialty', false)
            ->assertDontSee('specialty) }}', false);
    }
}
