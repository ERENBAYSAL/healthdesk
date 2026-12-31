<?php

namespace App\Support\Assistant;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Patient;
use App\Models\User;
use App\Support\MedicationSchedule;
use App\Support\SlotFinder;
use App\View\Components\AiAssistantWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * HealthDesk asistani. Disaridaki hicbir yapay zeka hizmetine baglanmaz; soru ve saglik verisi sunucudan cikmaz.
 *
 * Sira: acil durum -> randevu iptali -> doktor, bolum, tarih ve bos saat -> sikayet -> kisisel veri ve SSS -> yakin sorular.
 */
class Brain
{
    private const MATCH = 0.62;

    private const SUGGEST = 0.3;

    private const MONTHS = [
        'ocak' => 1, 'subat' => 2, 'mart' => 3, 'nisan' => 4, 'mayis' => 5, 'haziran' => 6, 'temmuz' => 7, 'agustos' => 8, 'eylul' => 9, 'ekim' => 10, 'kasim' => 11, 'aralik' => 12,
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
    ];

    private const WEEKDAYS = [
        'pazartesi' => 1, 'sali' => 2, 'carsamba' => 3, 'persembe' => 4, 'cuma' => 5, 'cumartesi' => 6, 'pazar' => 0,
        'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 0,
    ];

    private User $user;

    private ?Patient $patient = null;

    /**
     * @param  array{doctors?: list<int>}  $context  onceki sorudan kalan konu
     * @return array{text: string, actions: list<array{label: string, url: string}>, suggestions: list<string>, context: array<string, mixed>}
     */
    public function answer(User $user, string $question, array $context = []): array
    {
        $this->user = $user;
        $this->patient = $user->role === 'patient' ? $user->patient : null;
        $text = $this->expand(TextTools::fold($question));

        return $this->emergency($text)
            ?? $this->cancellation($text)
            ?? $this->doctorsAndSlots($text, $context)
            ?? $this->symptom($text)
            ?? $this->direct($text)
            ?? $this->knownAnswer($question, $text)
            ?? $this->unsure($question, $text);
    }

    private function expand(string $text): string
    {
        return implode(' ', array_map(fn (string $word) => Knowledge::SHORTHAND[$word] ?? $word, explode(' ', $text)));
    }

    /** @return list<string> */
    public static function starters(User $user): array
    {
        return array_map(fn (string $key) => __('ui.' . $key), match ($user->role) {
            'patient' => ['chip_next', 'chip_labs', 'chip_debt', 'chip_doctors'],
            'doctor' => ['chip_today', 'chip_next_patient'],
            'admin' => ['chip_revenue', 'chip_top_doctor'],
            default => [],
        });
    }

    private function emergency(string $text): ?array
    {
        if (! $this->mentions($text, Knowledge::EMERGENCY)) {
            return null;
        }

        return $this->reply((string) trans('assistant.faqs')[Knowledge::EMERGENCY_FAQ]['answer']);
    }

    private function cancellation(string $text): ?array
    {
        if (! $this->patient || ! $this->mentions($text, Knowledge::CANCEL) || $this->mentions($text, ['doktor iptal', 'nasil iptal'])) {
            return null;
        }

        return $this->upcoming() ?? $this->reply(__('assistant.dynamic.next_appointment_none'), [['appointments.book', 'nav.book_appointment']]);
    }

    private function doctorsAndSlots(string $text, array $context): ?array
    {
        $named = $this->doctorsByName($text);
        $specialty = $this->specialty($text);
        $doctors = $named->isNotEmpty() ? $named : ($specialty ? Doctor::with('user')->where('specialty', $specialty)->orderBy('id')->get() : collect());
        $date = $this->date($text);
        $wantsSlots = $this->mentions($text, Knowledge::AVAILABILITY) || $date !== null;

        // "Peki yarin?" gibi devam sorularinda son konusulan doktorlar kullanilir.
        if ($doctors->isEmpty() && $wantsSlots && ! empty($context['doctors']) && ! $this->mentions($text, ['randevum', 'randevularim', 'hasta', 'my appointment'])) {
            $doctors = Doctor::with('user')->whereIn('id', $context['doctors'])->get();
        }

        if ($doctors->isEmpty()) {
            return null;
        }

        if ($wantsSlots && $this->patient) {
            return $this->slots($doctors->take(3), $date);
        }

        if ($named->count() === 1) {
            $doctor = $named->first();

            return $this->reply(
                $doctor->user->name . ', ' . __('specialties.' . $doctor->specialty) . ($doctor->bio ? "\n" . $doctor->bio : ''),
                $this->patient ? [['appointments.book', 'nav.book_appointment']] : [],
                ['doctors' => [$doctor->id]],
            );
        }

        $list = $doctors->map(fn (Doctor $doctor) => '• ' . $doctor->user->name)->implode("\n");

        return $this->reply(
            __('ui.asst_doctors', ['specialty' => __('specialties.' . $doctors->first()->specialty)]) . "\n" . $list,
            $this->patient ? [['appointments.book', 'nav.book_appointment'], ['doctors.index', 'nav.our_doctors']] : [],
            ['doctors' => $doctors->pluck('id')->all()],
        );
    }

    private function slots(Collection $doctors, ?Carbon $date): array
    {
        $lines = $doctors->map(function (Doctor $doctor) use ($date) {
            // Tarih verilmediyse onumuzdeki iki hafta icindeki ilk bos gun aranir.
            $days = $date ? [$date] : array_map(fn (int $i) => today()->addDays($i), range(0, 14));

            foreach ($days as $day) {
                $found = $day->lt(today()) || $day->gt(today()->addDays(SlotFinder::HORIZON_DAYS))
                    ? ['slots' => [], 'message' => $day->lt(today()) ? null : __('flash.booking_too_far', ['days' => SlotFinder::HORIZON_DAYS])]
                    : SlotFinder::forDate($this->patient, $doctor, $day->copy());

                if ($found['slots'] !== []) {
                    return '• ' . __('ui.asst_slots', [
                        'doctor' => $doctor->user->name,
                        'date' => $day->translatedFormat('j F, l'),
                        'times' => implode(', ', array_column(array_slice($found['slots'], 0, 6), 'time')),
                    ]);
                }

                if ($date && $found['message']) {
                    return '• ' . $doctor->user->name . ': ' . $found['message'];
                }
            }

            return '• ' . __('ui.asst_no_slots', ['doctor' => $doctor->user->name, 'date' => ($date ?? today())->translatedFormat('j F, l')]);
        });

        return $this->reply($lines->implode("\n"), [['appointments.book', 'nav.book_appointment']], ['doctors' => $doctors->pluck('id')->all()]);
    }

    private function symptom(string $text): ?array
    {
        if ($this->user->role !== 'patient') {
            return null;
        }

        // "Tansiyonum kac?" sikayet degil, kayitli olcum sorusudur.
        if ($this->mentions($text, Knowledge::PERSONAL['last_measurements']) && $this->mentions($text, ['kac', 'nedir', 'neydi', 'son olcum', 'goster', 'what is', 'what was', 'show'])) {
            return null;
        }

        $hurts = $this->mentions($text, Knowledge::PAIN);

        foreach (array_keys(Knowledge::SYMPTOMS) as $specialty) {
            if ($this->mentions($text, Knowledge::SYMPTOMS[$specialty]) || ($hurts && $this->mentions($text, Knowledge::BODY[$specialty] ?? []))) {
                return $this->reply(
                    __('ui.asst_symptom', ['specialty' => __('specialties.' . $specialty)]),
                    [['triage.create', 'nav.quick_assessment'], ['appointments.book', 'nav.book_appointment']],
                    ['doctors' => Doctor::where('specialty', $specialty)->pluck('id')->all()],
                );
            }
        }

        return null;
    }

    /** Kesin soyleyisler: puanlamaya gerek kalmadan dogru yanita gider. */
    private function direct(string $text): ?array
    {
        // Hazir dugmeler her dilde dogru yanita gider.
        foreach (Knowledge::CHIPS as $chip => $key) {
            if (in_array($key, $this->dataKeys(), true) && $text === TextTools::fold(__('ui.' . $chip))) {
                return $this->personal($key);
            }
        }

        if (! $this->mentions($text, Knowledge::HOW_TO)) {
            foreach (array_intersect_key(Knowledge::PERSONAL, array_flip($this->dataKeys())) as $key => $phrases) {
                if ($this->mentions($text, $phrases)) {
                    return $this->personal($key);
                }
            }
        }

        foreach (Knowledge::FAQ_PHRASES as $index => $phrases) {
            if ($this->allowedFaq($index) && $this->mentions($text, $phrases)) {
                return $this->faq($index);
            }
        }

        return null;
    }

    private function faq(int $index): array
    {
        $link = Knowledge::FAQ_LINKS[$index] ?? null;

        return $this->reply((string) trans('assistant.faqs')[$index]['answer'], $link ? [$link] : []);
    }

    private function allowedFaq(int $index): bool
    {
        return match (true) {
            in_array($index, Knowledge::DOCTOR_FAQS, true) => $this->user->role === 'doctor',
            in_array($index, Knowledge::ADMIN_FAQS, true) => $this->user->role === 'admin',
            default => true,
        };
    }

    private function personal(string $key): array
    {
        if ($key === 'next_appointment' && $this->patient) {
            return $this->upcoming() ?? $this->reply(__('assistant.dynamic.next_appointment_none'), [['appointments.book', 'nav.book_appointment']]);
        }

        if ($key === 'today_medicines') {
            $doses = MedicationSchedule::forDay($this->patient);
            $lines = $doses->map(fn (array $dose) => '• ' . $dose['due']->format('H:i') . ', ' . $dose['plan']->name . ($dose['taken'] ? ' (' . __('care.taken') . ')' : ''));

            return $this->reply($doses->isEmpty() ? __('care.no_medicines') : __('care.today_medicines') . ":\n" . $lines->implode("\n"), [['medications', 'care.medications_title']]);
        }

        if ($key === 'last_measurements') {
            $latest = Measurement::where('patient_id', $this->patient->id)->orderByDesc('measured_at')->get()->unique('type');
            $lines = $latest->map(fn (Measurement $m) => '• ' . __('care.type_' . $m->type) . ': ' . $m->label() . ' (' . $m->measured_at->format('d.m.Y') . ')');

            return $this->reply($latest->isEmpty() ? __('care.no_measurements') : __('care.asst_measurements') . "\n" . $lines->implode("\n"), [['tracking', 'care.tracking_title']]);
        }

        if ($key === 'pending_invoice' && $this->patient) {
            return $this->unpaid();
        }

        $answers = app(AiAssistantWidget::class)->answers($this->user);

        return $this->reply((string) $answers[$key], array_filter([Knowledge::DATA_LINKS[$key] ?? null]));
    }

    private function knownAnswer(string $question, string $text): ?array
    {
        $best = $this->rank($question, $text)->first();

        if (! $best || $best['score'] < self::MATCH) {
            return null;
        }

        return $best['type'] === 'faq' ? $this->faq($best['key']) : $this->personal($best['key']);
    }

    private function unsure(string $question, string $text): array
    {
        $close = $this->rank($question, $text)
            ->filter(fn (array $row) => $row['score'] >= self::SUGGEST)
            ->unique('key')
            ->take(3)
            ->map(fn (array $row) => Str::ucfirst($row['phrase']))
            ->values()
            ->all();

        return $close !== []
            ? ['suggestions' => $close] + $this->reply(__('ui.asst_unsure'))
            : $this->reply((string) __('assistant.fallback'));
    }

    /** Kisisel sorular ve SSS ayni terazide tartilir; ender gecen kelimeler daha belirleyicidir. */
    private function rank(string $question, string $text): Collection
    {
        $stems = TextTools::stems($text);
        $raw = Str::lower($question);
        $phrases = collect();

        $available = $this->dataKeys();
        foreach ((array) trans('assistant.dynamic_triggers') as $key => $triggers) {
            if (in_array($key, $available, true)) {
                foreach ($triggers as $phrase) {
                    $phrases->push(['type' => 'data', 'key' => $key, 'phrase' => $phrase, 'bonus' => 0.06]);
                }
            }
        }
        foreach ((array) trans('assistant.faqs') as $index => $faq) {
            if (! $this->allowedFaq($index)) {
                continue;
            }
            foreach ($faq['keywords'] as $phrase) {
                $phrases->push(['type' => 'faq', 'key' => $index, 'phrase' => $phrase, 'bonus' => 0.0]);
            }
        }

        $phrases = $phrases->map(fn (array $row) => $row + ['folded' => TextTools::fold($row['phrase']), 'stems' => TextTools::stems(TextTools::fold($row['phrase']))]);
        $frequency = array_count_values($phrases->flatMap(fn (array $row) => $row['stems'])->all());
        $weight = fn (string $stem) => 1 / (1 + log($frequency[$stem] ?? 1));

        return $phrases->map(function (array $row) use ($stems, $raw, $text, $weight) {
            $score = 0.0;

            if ($row['stems'] !== [] && $stems !== []) {
                $total = $hit = 0.0;
                $used = [];
                foreach ($row['stems'] as $stem) {
                    $total += $weight($stem);
                    $similarity = 0.0;
                    foreach ($stems as $index => $candidate) {
                        $value = TextTools::similarity($candidate, $stem);
                        if ($value > $similarity) {
                            $similarity = $value;
                            $match = $index;
                        }
                    }
                    if ($similarity > 0) {
                        $used[$match] = true;
                    }
                    $hit += $weight($stem) * $similarity;
                }
                $score = 0.7 * $hit / $total + 0.3 * count($used) / count($stems);
            }

            // Kelimelere ayrilmayan diller ve birebir gecen ifadeler.
            $phrase = Str::lower($row['phrase']);
            if (mb_strlen($phrase) >= 2 && (str_contains($raw, $phrase) && ! preg_match('/^\p{Latin}{1,3}$/u', $phrase) || ($row['folded'] !== '' && str_contains(' ' . $text . ' ', ' ' . $row['folded'] . ' ')))) {
                $score = max($score, 0.8 + min(0.15, mb_strlen($phrase) / 200));
            }

            return $row + ['score' => $score > 0 ? $score + $row['bonus'] : 0.0];
        })->sortByDesc('score')->values();
    }

    /** @return list<string> */
    private function dataKeys(): array
    {
        return match (true) {
            $this->patient !== null => ['today_medicines', 'last_measurements', 'next_appointment', 'appointment_history', 'appointment_count', 'last_prescription', 'last_lab_result', 'pending_invoice', 'total_paid', 'last_payment_date', 'my_doctors'],
            $this->user->role === 'doctor' && $this->user->doctor !== null => ['today_appointments', 'next_appointment_doctor', 'week_appointments', 'total_patients', 'completion_rate'],
            $this->user->role === 'admin' => ['system_overview', 'monthly_revenue', 'top_doctor', 'new_patients_week'],
            default => [],
        };
    }

    private function upcoming(): ?array
    {
        $items = $this->patient->appointments()->with('doctor.user')
            ->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')->take(5)->get();

        if ($items->isEmpty()) {
            return null;
        }

        $list = $items->map(fn ($item) => '• ' . $item->scheduled_at->translatedFormat('j F, l') . ' ' . $item->scheduled_at->format('H:i') . ', ' . $item->doctor->user->name)->implode("\n");

        return $this->reply(__('ui.asst_upcoming') . "\n" . $list, [['dashboard', 'dashboard.my_appointments']], ['doctors' => $items->pluck('doctor_id')->unique()->values()->all()]);
    }

    private function unpaid(): array
    {
        $invoices = Invoice::with('appointment.doctor.user')->where('status', '!=', 'paid')
            ->whereHas('appointment', fn ($query) => $query->where('patient_id', $this->patient->id))->get();

        if ($invoices->isEmpty()) {
            return $this->reply(__('assistant.dynamic.pending_invoice_none'));
        }

        $amount = fn (Invoice $invoice) => (float) ($invoice->patient_payable_amount ?: $invoice->amount);
        $list = $invoices->map(fn (Invoice $invoice) => '• ' . $invoice->appointment->doctor->user->name . ', ' . $invoice->appointment->scheduled_at->format('d.m.Y') . ': ' . number_format($amount($invoice), 2) . ' ₺')->implode("\n");
        $reply = $this->reply(__('ui.asst_unpaid') . "\n" . $list, [['patient.visits', 'visits.title']]);

        if ($invoices->count() === 1) {
            array_unshift($reply['actions'], ['label' => __('payment.pay_now'), 'url' => route('payments.create', $invoices->first())]);
        }

        return $reply;
    }

    private function doctorsByName(string $text): Collection
    {
        $words = preg_split('/[\s.:]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $scored = Doctor::with('user')->get()->map(function (Doctor $doctor) use ($words) {
            $name = array_filter(explode(' ', TextTools::fold((string) $doctor->user?->name)), fn ($part) => strlen(trim($part, '.')) > 2);
            $hits = 0;
            foreach ($name as $part) {
                foreach ($words as $word) {
                    // "ayse", "aysenin", "yilmaza" ayni ada gider; "can" gibi kisa adlar tam yazilmalidir.
                    if ($word === $part || (strlen($part) >= 4 && str_starts_with($word, $part) && strlen($word) - strlen($part) <= 4)) {
                        $hits++;
                        break;
                    }
                }
            }

            return ['doctor' => $doctor, 'hits' => $hits];
        });
        $most = $scored->max('hits');

        // Yalnizca soyad ya da ad gectiginde, "deniz" gibi gunluk kelimelerle karismasin diye doktor sozcugu aranir.
        if (! $most || ($most === 1 && ! preg_match('/\b(dr|doktor|doctor|hoca|bey|hanim|bos|musait|randevu)/', $text))) {
            return collect();
        }

        return $scored->where('hits', $most)->pluck('doctor')->values();
    }

    private function specialty(string $text): ?string
    {
        foreach (Knowledge::SPECIALTY_WORDS as $specialty => $words) {
            $localized = TextTools::fold(__('specialties.' . $specialty));
            if ($this->mentions($text, $words) || ($localized !== '' && TextTools::containsPhrase($text, $localized))) {
                return $specialty;
            }
        }

        return null;
    }

    private function date(string $text): ?Carbon
    {
        if (preg_match('/\b(obur gun|ertesi gun|day after tomorrow)\b/', $text)) {
            return today()->addDays(2);
        }
        if (preg_match('/\b(yarin|tomorrow)/', $text)) {
            return today()->addDay();
        }
        if (preg_match('/\b(bugun|today)/', $text)) {
            return today();
        }

        if (preg_match('/\b(\d{1,2})[ .]([a-z]+|\d{1,2})\b/', $text, $m) || preg_match('/\b([a-z]+) (\d{1,2})\b/', $text, $m)) {
            [$day, $month] = is_numeric($m[1]) ? [(int) $m[1], $m[2]] : [(int) $m[2], $m[1]];
            $month = is_numeric($month) ? (int) $month : $this->lookup(self::MONTHS, $month);
            if ($month && checkdate($month, $day, 2028)) {
                $date = Carbon::create(today()->year, $month, 1)->startOfDay();
                $date = checkdate($month, $day, $date->year) ? $date->day($day) : null;

                return $date?->lt(today()) ? $date->addYear() : $date;
            }
        }

        foreach (explode(' ', $text) as $word) {
            $weekday = $this->lookup(self::WEEKDAYS, $word);
            if ($weekday !== null) {
                return today()->dayOfWeek === $weekday ? today() : today()->next($weekday);
            }
        }

        return null;
    }

    /** En uzun eslesen anahtar kazanir: "pazartesiye" pazar degil pazartesidir. */
    private function lookup(array $map, string $word): ?int
    {
        $best = null;
        foreach ($map as $key => $value) {
            if (str_starts_with($word, $key) && strlen($word) - strlen($key) <= 3 && ($best === null || strlen($key) > strlen($best))) {
                $best = $key;
            }
        }

        return $best === null ? null : $map[$best];
    }

    /** @param list<string> $phrases */
    private function mentions(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (TextTools::containsPhrase($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<array{0: string, 1: string}> $links rota adi ve ceviri anahtari */
    private function reply(string $text, array $links = [], array $context = []): array
    {
        $actions = [];
        foreach ($links as [$route, $label]) {
            if (Route::has($route)) {
                $actions[] = ['label' => __($label), 'url' => route($route)];
            }
        }

        // Dil dosyalarinda satir sonu yer yer "\n" yazisi olarak duruyor.
        return ['text' => str_replace('\n', "\n", $text), 'actions' => $actions, 'suggestions' => [], 'context' => $context];
    }
}
