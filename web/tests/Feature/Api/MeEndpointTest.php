<?php

namespace Tests\Feature\Api;

use App\Models\TemporaryPassword;
use App\Models\User;
use App\Support\TemporaryPasswords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeEndpointTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Zx7Qm2Kp9Lw';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function patient(): User
    {
        return User::factory()->create(['role' => 'patient', 'password' => self::PASSWORD]);
    }

    private function usedTemporaryPassword(User $user): void
    {
        TemporaryPasswords::issue($user);
        TemporaryPassword::where('user_id', $user->id)->update(['used_at' => now()]);
    }

    public function test_me_returns_the_user_without_secrets_and_no_warning_by_default(): void
    {
        $user = $this->patient();
        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email)
            ->assertJsonPath('role', 'patient')
            ->assertJsonPath('must_change_password', false)
            ->assertJsonMissingPath('password');
    }

    public function test_requesting_a_temporary_password_without_using_it_shows_no_warning(): void
    {
        $user = $this->patient();
        TemporaryPasswords::issue($user);
        Sanctum::actingAs($user);

        $this->getJson('/api/me')->assertOk()->assertJsonPath('must_change_password', false);
    }

    public function test_signing_in_with_a_temporary_password_shows_the_warning(): void
    {
        $user = $this->patient();
        $this->usedTemporaryPassword($user);
        Sanctum::actingAs($user);

        $this->getJson('/api/me')->assertOk()->assertJsonPath('must_change_password', true);
    }

    public function test_the_warning_goes_away_after_the_password_is_changed(): void
    {
        $user = $this->patient();
        $this->usedTemporaryPassword($user);
        Sanctum::actingAs($user);

        $this->postJson('/api/password/change', [
            'current_password' => self::PASSWORD,
            'password' => 'Nw8Rt3Yb6Hq',
            'password_confirmation' => 'Nw8Rt3Yb6Hq',
        ])->assertOk();

        $this->getJson('/api/me')->assertOk()->assertJsonPath('must_change_password', false);
    }
}
