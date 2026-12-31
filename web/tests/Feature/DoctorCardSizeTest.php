<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DoctorCardSizeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
        app()->setLocale('tr');
    }

    private function patient(): User
    {
        return User::where('email', 'ahmet.yildirim@healthdesk.test')->firstOrFail();
    }

    public function test_the_guest_list_uses_portrait_photos_in_four_columns(): void
    {
        $html = $this->withSession(['locale' => 'tr'])->get('/doctors')->assertOk()->getContent();

        $this->assertStringContainsString('hd-portrait', $html);
        $this->assertStringContainsString('xl:grid-cols-4', $html);
    }

    public function test_the_logged_in_list_uses_portrait_photos_in_four_columns(): void
    {
        $html = $this->withSession(['locale' => 'tr'])->actingAs($this->patient())->get(route('doctors.index'))->assertOk()->getContent();

        $this->assertStringContainsString('hd-portrait', $html);
        $this->assertStringContainsString('xl:grid-cols-4', $html);
    }

    public function test_the_wizard_doctor_step_uses_the_compact_cards_too(): void
    {
        $html = $this->withSession(['locale' => 'tr'])->actingAs($this->patient())->get(route('appointments.book'))->assertOk()->getContent();

        $this->assertStringContainsString('aspect-square', $html);
        $this->assertStringNotContainsString('aspect-[4/5]', $html);
        $this->assertStringContainsString('chooseDoctor(', $html);
    }
}
