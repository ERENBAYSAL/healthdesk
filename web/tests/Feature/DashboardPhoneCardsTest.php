<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DashboardPhoneCardsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_quick_action_cards_stack_their_icon_on_phones(): void
    {
        foreach (['patient', 'doctor'] as $role) {
            $user = $this->makeUser($role);
            $role === 'patient' ? $this->makePatient($user) : $this->makeDoctor($user);

            $html = $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

            $stacked = $role === 'patient' ? 'flex flex-col items-start gap-2 sm:flex-row' : 'flex flex-col items-start gap-3 sm:flex-row';
            $this->assertStringContainsString($stacked, $html, $role);
            if ($role === 'patient') {
                $this->assertStringContainsString('min-w-0 break-words', $html);
            }
            $this->assertStringNotContainsString('hd-card p-4 flex items-center gap-3', $html, $role);
        }
    }
}
