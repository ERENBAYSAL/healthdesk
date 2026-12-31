<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2027-03-09 11:00')); // sali
        $this->seed(DemoSeeder::class);
        $this->withSession(['locale' => 'tr']);
    }

    private function ask(string $message, string $who = 'ahmet.yildirim'): array
    {
        return $this->actingAs(User::where('email', $who . '@healthdesk.test')->firstOrFail())
            ->postJson(route('assistant'), ['message' => $message])->assertOk()->json();
    }

    #[DataProvider('patientQuestions')]
    public function test_it_understands_patients(string $question, string $expected): void
    {
        $this->assertStringContainsString($expected, $this->ask($question)['text']);
    }

    public static function patientQuestions(): array
    {
        return [
            'yazim hatasi' => ['randevum ne zmn', 'Yaklaşan randevularınız'],
            'turkce harfsiz' => ['bir sonraki randevumu soyler misin', 'Dr. Ayşe Yılmaz'],
            'tahlil' => ['son tahlilim', 'MR (Beyin)'],
            'ilac' => ['ilaçlarım neler', 'Amlodipin'],
            'borc' => ['borcum varmı', 'Dr. Selin Arslan'],
            'bolum' => ['göz doktorları kimler', 'Dr. Gizem Akın'],
            'doktor' => ['Dr. Ayşe Yılmaz kim', 'Kardiyoloji'],
            'sikayet' => ['başım çok ağrıyor', 'Nöroloji'],
            'acil' => ['göğsüm sıkışıyor nefes alamıyorum', '112'],
            'sss' => ['sigorta karşılıyor mu', 'SGK'],
            'nasil' => ['reçetemi nasıl indiririm', 'PDF'],
        ];
    }

    public function test_it_finds_free_times_and_follows_the_conversation(): void
    {
        $doctor = Doctor::whereHas('user', fn ($q) => $q->where('name', 'Dr. Aslı Erdem'))->firstOrFail();
        Appointment::create(['patient_id' => User::where('email', 'selma.korkmaz@healthdesk.test')->firstOrFail()->patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => '2027-03-10 08:00', 'status' => 'confirmed']);

        $first = $this->ask('aslı erdem yarın müsait mi');
        $this->assertStringContainsString('10 Mart', $first['text']);
        $this->assertStringContainsString('08:30', $first['text']);
        $this->assertStringNotContainsString('08:00', $first['text'], 'dolu saat onerilmemeli');
        $this->assertSame(route('appointments.book'), $first['actions'][0]['url']);

        $next = $this->ask('peki perşembe?');
        $this->assertStringContainsString('Dr. Aslı Erdem', $next['text']);
        $this->assertStringContainsString('11 Mart', $next['text']);
    }

    public function test_doctors_and_admins_get_their_own_answers(): void
    {
        $this->assertStringContainsString('Ahmet Yıldırım', $this->ask('sıradaki hastam kim', 'ayse.yilmaz')['text']);
        $this->assertStringContainsString('gelir', $this->ask('bu ay ne kadar kazandık', 'admin')['text']);
        // Hasta, yonetici verisine soruyla ulasamaz.
        $this->assertStringNotContainsString('gelir elde edildi', $this->ask('bu ay ne kadar gelir elde edildi')['text']);
    }

    public function test_an_unclear_question_gets_suggestions_or_the_fallback(): void
    {
        $this->assertSame(__('assistant.fallback', [], 'tr'), $this->ask('asdfgh qwerty')['text']);
        $this->assertNotEmpty($this->ask('kart limiti ve fatura ekstresi')['text']);
    }

    public function test_it_answers_in_every_language(): void
    {
        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $this->withSession(['locale' => $locale]);
            $chips = ['chip_next' => 'ahmet.yildirim', 'chip_labs' => 'ahmet.yildirim', 'chip_debt' => 'ahmet.yildirim', 'chip_doctors' => 'ahmet.yildirim', 'chip_today' => 'ayse.yilmaz', 'chip_next_patient' => 'ayse.yilmaz', 'chip_revenue' => 'admin', 'chip_top_doctor' => 'admin'];
            foreach ($chips as $chip => $who) {
                $text = $this->ask(__('ui.' . $chip, [], $locale), $who)['text'];
                $this->assertNotSame(__('assistant.fallback', [], $locale), $text, "{$locale} {$chip}");
                $this->assertNotSame(__('ui.asst_unsure', [], $locale), $text, "{$locale} {$chip}");
            }
        }
    }

    public function test_it_needs_a_login_and_limits_the_message(): void
    {
        $this->postJson(route('assistant'), ['message' => 'merhaba'])->assertUnauthorized();
        $this->actingAs(User::firstOrFail())->postJson(route('assistant'), ['message' => str_repeat('a', 301)])->assertUnprocessable();
        $this->postJson(route('assistant'), ['message' => ['a']])->assertUnprocessable();
    }
}
