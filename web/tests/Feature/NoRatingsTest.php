<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Illustrations;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NoRatingsTest extends TestCase
{
    use RefreshDatabase;

    private const STAR = 'M12 2l3.09 6.26L22 9.27';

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

    public function test_the_review_routes_are_gone(): void
    {
        foreach (['reviews.create', 'reviews.store', 'admin.reviews', 'admin.reviews.destroy'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }
    }

    public function test_no_page_shows_stars_or_the_no_ratings_notice(): void
    {
        $pages = [
            [null, '/'],
            [null, '/doctors'],
            ['ahmet.yildirim@healthdesk.test', route('doctors.index')],
            ['ahmet.yildirim@healthdesk.test', route('appointments.book')],
            ['ahmet.yildirim@healthdesk.test', route('patient.visits')],
            ['ahmet.yildirim@healthdesk.test', route('dashboard')],
            ['ayse.yilmaz@healthdesk.test', route('dashboard')],
            ['ayse.yilmaz@healthdesk.test', route('doctor.profile.show')],
        ];

        foreach ($pages as [$email, $url]) {
            $request = $this->withSession(['locale' => 'tr']);

            if ($email) {
                $request = $request->actingAs($this->member($email));
            }

            $request->get($url)->assertOk()
                ->assertDontSee(self::STAR, false)
                ->assertDontSee(__('doctors.no_reviews'));
        }
    }

    public function test_the_doctor_dashboard_has_no_rating_box_but_keeps_the_next_appointment(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->member('ayse.yilmaz@healthdesk.test'))
            ->get(route('dashboard'))->assertOk()
            ->assertDontSee(__('dashboard.stat_rating'))
            ->assertSee(__('dashboard.stat_next_appointment'));
    }

    public function test_the_doctor_preview_shows_the_bio_instead_of_reviews(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->member('ahmet.yildirim@healthdesk.test'))
            ->get(route('doctors.index'))->assertOk()
            ->assertSee('yüksek tansiyon ve koroner arter hastalıkları')
            ->assertDontSee(__('doctors.reviews_title'));
    }

    public function test_the_wizard_shows_the_specialty_illustrations(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->member('ahmet.yildirim@healthdesk.test'))
            ->get(route('appointments.book'))->assertOk()
            ->assertSee((string) Illustrations::specialty('Kardiyoloji'), false);
    }

    public function test_the_assistant_no_longer_mentions_ratings_or_reviews(): void
    {
        $gone = [
            'tr' => ['değerlendirme puanlarını', 'doktor değerlendirmesi'],
            'en' => ['specialty and rating', 'doctor reviews'],
            'de' => ['Fachgebiet und Bewertung', 'Arztbewertungen'],
            'fr' => ['la note de chaque médecin', 'avis sur les médecins'],
            'ru' => ['специальность и рейтинг', 'отзывах о врачах'],
            'ar' => ['تخصص وتقييم', 'تقييمات الأطباء'],
            'es' => ['la valoración de cada médico', 'valoraciones de médicos'],
            'it' => ['la valutazione di ogni medico', 'recensioni dei medici'],
            'zh' => ['专业和评分', '医生评价'],
            'ja' => ['診療科と評価', '医師の口コミ'],
        ];

        foreach ($gone as $locale => [$inAnswer, $inFallback]) {
            $faqs = trans('assistant.faqs', [], $locale);

            $this->assertStringNotContainsString($inAnswer, (string) $faqs[11]['answer'], "{$locale} SSS 11");
            $this->assertStringNotContainsString($inFallback, (string) trans('assistant.fallback', [], $locale), "{$locale} yedek yanit");
        }
    }
}
