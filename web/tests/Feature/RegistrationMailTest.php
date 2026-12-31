<?php

namespace Tests\Feature;

use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationMailTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'name' => 'Yeni Kisi',
            'email' => 'yeni.kisi@example.com',
            'password' => 'Zx7Qm2Kp9Lw',
            'password_confirmation' => 'Zx7Qm2Kp9Lw',
            'terms' => '1',
        ];
    }

    public function test_registering_sends_only_the_welcome_mail(): void
    {
        Mail::fake();
        Notification::fake();

        $this->post('/register', $this->payload())->assertRedirect(route('dashboard'));

        Mail::assertQueued(WelcomeMail::class, 1);
        Notification::assertNothingSent();
    }

    public function test_a_new_account_can_use_the_app_without_verifying_the_email(): void
    {
        Mail::fake();

        $this->followingRedirects()->post('/register', $this->payload())
            ->assertOk()
            ->assertSee(route('patient.profile.create'), false);

        $this->assertAuthenticated();
        $this->assertNull(User::where('email', 'yeni.kisi@example.com')->firstOrFail()->email_verified_at);
    }
}
