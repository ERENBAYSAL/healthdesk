<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DoctorCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
        app()->setLocale('tr');
    }

    private function member(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function patient()
    {
        return $this->member('ahmet.yildirim@healthdesk.test');
    }

    public function test_the_guest_list_uses_the_public_header_and_the_new_cards(): void
    {
        $html = $this->withSession(['locale' => 'tr'])->get('/doctors')->assertOk()
            ->assertSee('Dr. Ayşe Yılmaz')
            ->assertSee(route('register'), false)
            ->assertSee(route('locale.set', 'en'), false)
            ->assertDontSee('fonts.bunny.net', false)
            ->getContent();

        $this->assertStringContainsString(asset('images/home/doctor-3.webp'), $html);
        $this->assertStringContainsString('Kardiyoloji', $html);
    }

    public function test_patients_get_the_booking_link_and_the_waitlist_button(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->patient())->get(route('doctors.index'))->assertOk()
            ->assertSee(route('appointments.book'), false)
            ->assertSee(route('waitlist.join', 3), false);
    }

    public function test_doctors_and_admins_do_not_see_the_waitlist_button(): void
    {
        foreach (['ayse.yilmaz@healthdesk.test', 'admin@healthdesk.test'] as $email) {
            $this->withSession(['locale' => 'tr'])->actingAs($this->member($email))->get(route('doctors.index'))->assertOk()
                ->assertSee('Dr. Mehmet Kaya')
                ->assertDontSee(route('waitlist.join', 3), false);
        }
    }

    public function test_the_filters_still_work(): void
    {
        $user = $this->patient();

        // Sayfa metnine degil sayfaya giden doktor listesine bakilir: yardimci sohbet kutusu doktor adlarini sayfaya gomer.
        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('doctors.index', ['specialty' => 'Kardiyoloji']))->assertOk()
            ->assertViewHas('doctors', fn ($doctors) => $doctors->pluck('specialty')->unique()->values()->all() === ['Kardiyoloji'])
            ->assertSee('Dr. Ayşe Yılmaz');

        $this->get(route('doctors.index', ['search' => 'Mehmet']))->assertOk()
            ->assertViewHas('doctors', fn ($doctors) => $doctors->count() === 1 && $doctors->first()->user->name === 'Dr. Mehmet Kaya');
    }

    public function test_the_wizard_doctor_step_shows_photo_cards(): void
    {
        $html = $this->withSession(['locale' => 'tr'])->actingAs($this->patient())->get(route('appointments.book'))->assertOk()
            ->assertSee('Dr. Mehmet Kaya')
            ->getContent();

        $this->assertStringContainsString(asset('images/home/doctor-4.webp'), $html);
        $this->assertStringContainsString('chooseDoctor(4)', $html);
    }

    public function test_an_empty_search_shows_the_message_and_a_way_back(): void
    {
        $this->withSession(['locale' => 'tr'])->get('/doctors?search=zzzzbulunamaz')->assertOk()
            ->assertSee(__('doctors.no_results_for', ['search' => 'zzzzbulunamaz'], 'tr'))
            ->assertSee(__('doctors.show_all', [], 'tr'));
    }

    public function test_the_public_pages_link_to_the_login_page_and_can_change_theme(): void
    {
        foreach (['/', '/doctors'] as $path) {
            $this->get($path)->assertOk()->assertSee(route('login'), false)->assertSee('data-theme-toggle', false);
        }
    }

    public function test_cards_can_still_lift_on_hover(): void
    {
        $css = file_get_contents(base_path('resources/css/app.css'));

        $this->assertStringContainsString('animation: hd-rise 0.4s ease backwards;', $css);
        $this->assertStringNotContainsString('hd-rise 0.4s ease both', $css);
    }
}
