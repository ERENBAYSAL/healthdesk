<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
    }

    private function login(string $user)
    {
        return $this->post('/login', ['email' => $user . '@healthdesk.test', 'password' => 'demo1234']);
    }

    public function test_a_patient_continues_to_the_booking_page_after_logging_in(): void
    {
        $this->get('/appointments/book')->assertRedirect('/login');

        $this->login('ahmet.yildirim')->assertRedirect('/appointments/book');
    }

    public function test_other_roles_go_to_their_panel_instead_of_a_forbidden_page(): void
    {
        foreach (['ayse.yilmaz', 'admin'] as $user) {
            $this->get('/appointments/book')->assertRedirect('/login');
            $this->login($user)->assertRedirect('/dashboard');
            $this->post('/logout');
        }

        $this->get('/admin/patients')->assertRedirect('/login');
        $this->login('ahmet.yildirim')->assertRedirect('/dashboard');
    }
}
