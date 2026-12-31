<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\DoctorTemplate;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Measurement;
use App\Models\MedicationDose;
use App\Models\MedicationPlan;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\TimeOff;
use App\Models\TriageResult;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Support\FamilyAccounts;
use App\Support\Notify;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DemoSeeder extends Seeder
{
    private const PASSWORD = 'demo1234';

    /** Bolume gore demo muayene ucretleri (TL). */
    private const FEES = [
        'Kardiyoloji' => 450, 'Nöroloji' => 500, 'Dermatoloji' => 400, 'Ortopedi' => 500, 'Göz Hastalıkları' => 350,
        'Çocuk Sağlığı ve Hastalıkları' => 450, 'Gastroenteroloji' => 550, 'Göğüs Hastalıkları' => 600, 'Üroloji' => 500,
        'Genel Cerrahi' => 700, 'Dahiliye' => 400, 'Kulak Burun Boğaz Hastalıkları' => 450,
    ];

    /** @var array<string,bool> */
    private array $usedSlots = [];

    /** @var list<array{0: array<string,mixed>, 1: Appointment}> */
    private array $visits = [];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Demo data is never loaded in production.');

            return;
        }

        if (User::where('email', 'admin@healthdesk.test')->exists()) {
            $this->command?->warn('Demo data already present; nothing to do.');

            return;
        }

        Model::unguard();

        // Model olaylari kapali: yoksa her tohum kaydi denetim kaydi ve bildirim uretir (hepsi "Sistem" olarak gorunur).
        // Demo icin anlamli bildirimler ve denetim ornekleri asagida elle eklenir.
        Model::withoutEvents(function () {
            DB::transaction(function () {
                $this->createAdmin();
                $this->createStaff();
                $this->createDoctors();
                $patients = $this->createPatients();
                $this->createVisits($patients);
                $this->createTriage($patients);
                $this->createWaitlist($patients);
                $this->createEncounters();
                $this->createCareData($patients);
                $this->createTimeOff();
                $this->createNotifications($patients);
                $this->createAuditSamples($patients);
            });
        });

        Model::reguard();

        $this->command?->info('Demo data created. Password for every account: ' . self::PASSWORD);
    }

    private function makeUser(string $name, string $email, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
            'role' => $role,
            'email_verified_at' => now(),
            'terms_accepted_at' => now(),
        ]);
    }

    private function createAdmin(): void
    {
        $this->makeUser('Sistem Yöneticisi', 'admin@healthdesk.test', 'admin');
    }

    private function createStaff(): void
    {
        $this->makeUser('Derya Aslan', 'derya.aslan@healthdesk.test', 'staff');
    }

    private function createDoctors(): void
    {
        $rows = [
            [3, 'Dr. Ayşe Yılmaz', 'ayse.yilmaz', 'Kardiyoloji', 'Kalp ritim bozuklukları, yüksek tansiyon ve koroner arter hastalıkları üzerine çalışıyor. EKG ve efor testi sonuçlarını hastasıyla birlikte değerlendirir, tedaviyi yaşam tarzına göre planlar.'],
            [4, 'Dr. Mehmet Kaya', 'mehmet.kaya', 'Nöroloji', 'Baş ağrısı, migren ve uyku bozuklukları üzerine çalışıyor. Unutkanlık ve baş dönmesi şikayetlerinde ayrıntılı muayeneyle nedeni araştırır.'],
            [5, 'Dr. Zeynep Demir', 'zeynep.demir', 'Dermatoloji', 'Akne, egzama ve alerjik cilt reaksiyonları konusunda deneyimli. Ben takibi ve kişiye uygun cilt bakımı önerileri de sunar.'],
            [6, 'Dr. Ali Şahin', 'ali.sahin', 'Ortopedi', 'Spor yaralanmaları, bel ve boyun ağrıları ile eklem sorunları üzerine çalışıyor. Önce ameliyatsız seçenekleri değerlendirir, fizik tedavi sürecini yakından izler.'],
            [7, 'Dr. Elif Çelik', 'elif.celik', 'Göz Hastalıkları', 'Katarakt, kuru göz ve görme bozuklukları üzerine çalışıyor. Uzun süre ekrana bakan hastalar için düzenli göz kontrolü yapar.'],
            [8, 'Dr. Can Aydın', 'can.aydin', 'Çocuk Sağlığı ve Hastalıkları', 'Yenidoğandan ergenliğe kadar çocukların büyüme, gelişme ve aşı takibini yapıyor. Ailelere beslenme ve sık görülen hastalıklar konusunda yol gösterir.'],
            [10, 'Dr. Burak Öztürk', 'burak.ozturk', 'Gastroenteroloji', 'Reflü, gastrit ve bağırsak hastalıkları üzerine çalışıyor. Endoskopi sonuçlarını hastasına sade bir dille anlatır.'],
            [11, 'Dr. Selin Arslan', 'selin.arslan', 'Göğüs Hastalıkları', 'Astım, KOAH ve uzun süren öksürük konusunda deneyimli. Solunum testi yorumlar, sigarayı bırakmak isteyen hastalara destek olur.'],
            [12, 'Dr. Kerem Yıldız', 'kerem.yildiz', 'Üroloji', 'Böbrek taşı, idrar yolu enfeksiyonları ve prostat sağlığı üzerine çalışıyor. Düzenli kontrolle sorunları erken yakalamayı amaçlar.'],
            [13, 'Dr. Deniz Koç', 'deniz.koc', 'Genel Cerrahi', 'Fıtık, safra kesesi ve tiroit ameliyatları konusunda deneyimli. Ameliyat öncesi ve sonrası süreci hastasına adım adım açıklar.'],
            [14, 'Dr. Merve Polat', 'merve.polat', 'Dahiliye', 'Diyabet, yüksek tansiyon ve tiroit gibi uzun süreli hastalıkların takibini yapıyor. Genel sağlık kontrolü ve tahlil değerlendirmesi için de başvurulabilir.'],
            [15, 'Dr. Ece Yıldırım', 'ece.yildirim', 'Kulak Burun Boğaz Hastalıkları', 'Sinüzit, işitme kaybı ve boğaz enfeksiyonları üzerine çalışıyor. Horlama ve baş dönmesi şikayetlerini de değerlendirir.'],
            [16, 'Dr. Aslı Erdem', 'asli.erdem', 'Dahiliye', 'Kansızlık, vitamin eksikliği ve halsizlik şikayetleri üzerine çalışıyor. Genel sağlık kontrollerinde beslenme alışkanlıklarını da değerlendirir.'],
            [17, 'Dr. Hakan Aksoy', 'hakan.aksoy', 'Dahiliye', 'Yirmi yılı aşkın süredir iç hastalıkları alanında çalışıyor. İleri yaştaki hastaların ilaç düzeni ve kronik hastalık takibiyle ilgilenir.'],
            [18, 'Dr. Nazlı Güneş', 'nazli.gunes', 'Dahiliye', 'Tiroit hastalıkları, kolesterol yüksekliği ve kilo kontrolü üzerine çalışıyor. Tedavide küçük ve sürdürülebilir adımları önemser.'],
            [19, 'Dr. Tolga Uçar', 'tolga.ucar', 'Çocuk Sağlığı ve Hastalıkları', 'Çocuklarda alerji, astım ve sık tekrarlayan enfeksiyonlar üzerine çalışıyor. Muayenede çocuğun rahat hissetmesine özen gösterir.'],
            [20, 'Dr. İrem Sezer', 'irem.sezer', 'Çocuk Sağlığı ve Hastalıkları', 'Yenidoğan takibi, emzirme ve ek gıdaya geçiş konularında ailelere destek oluyor. Gelişim basamaklarını düzenli kontrollerle izler.'],
            [21, 'Dr. Levent Baş', 'levent.bas', 'Kardiyoloji', 'Kalp yetmezliği ve kapak hastalıkları konusunda deneyimli. Kalp krizi sonrası takip ve korunma programlarını yürütür.'],
            [22, 'Dr. Onur Tekin', 'onur.tekin', 'Ortopedi', 'Diz ve omuz sorunları, bağ yaralanmaları ve kırık takibi üzerine çalışıyor. Sporcuların sahaya güvenle dönmesine yardımcı olur.'],
            [23, 'Dr. Gizem Akın', 'gizem.akin', 'Göz Hastalıkları', 'Göz tansiyonu, retina hastalıkları ve çocuklarda göz tembelliği üzerine çalışıyor. Diyabet hastalarının yıllık göz kontrollerini yapar.'],
        ];

        foreach ($rows as [$id, $name, $local, $specialty, $bio]) {
            $user = $this->makeUser($name, $local . '@healthdesk.test', 'doctor');
            Doctor::create([
                'id' => $id,
                'user_id' => $user->id,
                'specialty' => $specialty,
                'phone' => '55500200' . str_pad((string) $id, 2, '0', STR_PAD_LEFT),
                'bio' => $bio,
                'consultation_fee' => self::FEES[$specialty],
            ]);
        }
    }

    /** @return array<string,Patient> */
    private function createPatients(): array
    {
        $rows = [
            'ahmet' => ['Ahmet Yıldırım', 'ahmet.yildirim', '10000000001', '1985-03-12', '5550010001', true, 'A+', 178, 82, 'Hipertansiyon', 'Amlodipin 5 mg', true],
            'selma' => ['Selma Korkmaz', 'selma.korkmaz', '10000000002', '1992-07-25', '5550010002', false, '0+', 165, 61, null, null, false],
            'emre' => ['Emre Aksoy', 'emre.aksoy', '10000000003', '1978-11-02', '5550010003', true, 'B+', 181, 90, null, null, false],
            'zeynep' => ['Zeynep Kurt', 'zeynep.kurt', '10000000004', '1999-01-30', '5550010004', false, 'AB+', 170, 58, null, null, true],
            'can' => ['Can Bozkurt', 'can.bozkurt', '10000000005', '1988-09-14', '5550010005', true, '0-', 183, 79, null, null, false],
        ];

        $reminder = collect(Schema::getColumns('patients'))->firstWhere('name', 'reminder_preference');
        $needsReminder = $reminder && ! $reminder['nullable'] && ($reminder['default'] ?? null) === null;

        $patients = [];
        foreach ($rows as $key => [$name, $local, $tc, $birth, $phone, $sgk, $blood, $height, $weight, $chronic, $meds, $donor]) {
            $user = $this->makeUser($name, $local . '@healthdesk.test', 'patient');
            $data = [
                'user_id' => $user->id,
                'tc_no' => $tc,
                'birth_date' => $birth,
                'phone' => $phone,
                'address' => 'Örnek Mah. Demo Sok. No:1, İstanbul',
                'blood_type' => $blood,
                'height_cm' => $height,
                'weight_kg' => $weight,
                'chronic_conditions' => $chronic,
                'current_medications' => $meds,
                'organ_donor' => $donor,
                'has_sgk' => $sgk,
            ];
            if ($key === 'ahmet') {
                $data['emergency_contact_name'] = 'Fatma Yıldırım';
                $data['emergency_contact_phone'] = '5550019999';
            }
            if ($needsReminder) {
                $data['reminder_preference'] = 'email';
            }
            $patients[$key] = Patient::create($data);
        }

        return $patients;
    }

    private function visitPlan(): array
    {
        return [
            ['p' => 'ahmet', 'doctor' => 3, 'days' => -20, 'time' => '09:00', 'status' => 'completed',
                'invoice' => [450, true],
                'rx' => [['Amlodipin 5 mg', 'Günde 1 tablet, sabah'], ['Aspirin 100 mg', 'Günde 1 tablet, yemekten sonra']],
                'labs' => [['EKG', 'Normal sinüs ritmi', 'images/lab-samples/ekg.jpg'], ['Tam Kan Sayımı', 'Normal sınırlar içinde', null]]],
            ['p' => 'ahmet', 'doctor' => 11, 'days' => -12, 'time' => '11:30', 'status' => 'completed',
                'invoice' => [600, false],
                'labs' => [['Röntgen (Göğüs)', 'Patolojik bulgu yok', 'images/lab-samples/rontgen.jpg']]],
            ['p' => 'ahmet', 'doctor' => 4, 'days' => -7, 'time' => '14:00', 'status' => 'completed',
                'invoice' => [500, true],
                'labs' => [['MR (Beyin)', 'Normal bulgular', 'images/lab-samples/mr.jpg']]],
            ['p' => 'ahmet', 'doctor' => 14, 'days' => -3, 'time' => '10:30', 'status' => 'completed'],
            ['p' => 'ahmet', 'doctor' => 3, 'days' => 2, 'time' => '10:00', 'status' => 'confirmed'],
            ['p' => 'ahmet', 'doctor' => 5, 'days' => 6, 'time' => '14:30', 'status' => 'confirmed'],
            ['p' => 'ahmet', 'doctor' => 6, 'days' => -5, 'time' => '16:00', 'status' => 'cancelled'],

            ['p' => 'selma', 'doctor' => 5, 'days' => -10, 'time' => '09:30', 'status' => 'completed',
                'invoice' => [400, true],
                'rx' => [['Hidrokortizon krem %1', 'Günde 2 kez, ince tabaka']]],
            ['p' => 'selma', 'doctor' => 7, 'days' => -4, 'time' => '15:00', 'status' => 'completed',
                'invoice' => [350, false],
                'rx' => [['Suni gözyaşı damlası', 'Günde 3-4 kez, her göze 1 damla']]],
            ['p' => 'selma', 'doctor' => 7, 'days' => 3, 'time' => '09:00', 'status' => 'confirmed'],

            ['p' => 'emre', 'doctor' => 10, 'days' => -15, 'time' => '10:00', 'status' => 'completed',
                'invoice' => [550, true]],
            ['p' => 'emre', 'doctor' => 12, 'days' => -40, 'time' => '13:30', 'status' => 'no_show'],
            ['p' => 'emre', 'doctor' => 13, 'days' => -9, 'time' => '08:30', 'status' => 'completed',
                'invoice' => [700, true]],

            ['p' => 'zeynep', 'doctor' => 8, 'days' => -8, 'time' => '11:00', 'status' => 'completed',
                'invoice' => [450, true]],
            ['p' => 'zeynep', 'doctor' => 3, 'days' => -18, 'time' => '15:30', 'status' => 'completed',
                'invoice' => [450, true]],

            ['p' => 'can', 'doctor' => 6, 'days' => -11, 'time' => '09:00', 'status' => 'completed',
                'invoice' => [500, true]],
            ['p' => 'can', 'doctor' => 14, 'days' => -6, 'time' => '13:00', 'status' => 'completed',
                'invoice' => [400, false]],
            ['p' => 'can', 'doctor' => 11, 'days' => 4, 'time' => '16:30', 'status' => 'confirmed'],
        ];
    }

    private function slot(int $days, string $time, int $doctorId): Carbon
    {
        $dir = $days < 0 ? -1 : 1;
        [$h, $m] = array_map('intval', explode(':', $time));
        $d = Carbon::now()->startOfDay()->addDays($days)->setTime($h, $m);

        do {
            while ($d->isWeekend()) {
                $d->addDays($dir);
            }
            $key = $doctorId . '|' . $d->format('Y-m-d H:i');
            $conflict = isset($this->usedSlots[$key]);
            if ($conflict) {
                $d->addDays($dir);
            }
        } while ($conflict);

        $this->usedSlots[$key] = true;

        return $d;
    }

    /** @param array<string,Patient> $patients */
    private function createVisits(array $patients): void
    {
        foreach ($this->visitPlan() as $v) {
            $patient = $patients[$v['p']];
            $at = $this->slot($v['days'], $v['time'], $v['doctor']);
            $past = $at->isPast();

            $appointment = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $v['doctor'],
                'scheduled_at' => $at,
                'status' => $v['status'],
                'reminder_sent' => $past,
                'created_at' => $past ? $at->copy()->subDays(3) : now(),
                'updated_at' => $past ? $at->copy() : now(),
            ]);

            $this->visits[] = [$v, $appointment];

            if (isset($v['invoice'])) {
                [$amount, $paid] = $v['invoice'];
                $split = Invoice::calculateSgkSplit((float) $amount, (bool) $patient->has_sgk);
                Invoice::create([
                    'appointment_id' => $appointment->id,
                    'amount' => $amount,
                    'status' => $paid ? 'paid' : 'unpaid',
                    'sgk_covered_amount' => $split['covered'],
                    'patient_payable_amount' => $split['payable'],
                    'card_last_four' => $paid ? '4242' : null,
                    'paid_at' => $paid ? $at->copy()->addDay() : null,
                    'created_at' => $at->copy()->addHour(),
                    'updated_at' => $paid ? $at->copy()->addDay() : $at->copy()->addHour(),
                ]);
            }

            if (! empty($v['rx'])) {
                $rx = Prescription::create([
                    'appointment_id' => $appointment->id,
                    'created_at' => $at->copy()->addHour(),
                    'updated_at' => $at->copy()->addHour(),
                ]);
                foreach ($v['rx'] as [$medicine, $dosage]) {
                    PrescriptionItem::create([
                        'prescription_id' => $rx->id,
                        'medicine_name' => $medicine,
                        'dosage' => $dosage,
                    ]);
                }
            }

            foreach ($v['labs'] ?? [] as [$test, $result, $image]) {
                // Ornek goruntu dosyasi yoksa kirik resim yerine yalnizca sonuc yazisi gosterilir.
                $image = $image && is_file(public_path($image)) ? $image : null;
                LabResult::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $v['doctor'],
                    'appointment_id' => $appointment->id,
                    'test_name' => $test,
                    'result' => $result,
                    'tested_at' => $at->copy(),
                    'image_path' => $image,
                    'created_at' => $at->copy()->addHour(),
                    'updated_at' => $at->copy()->addHour(),
                ]);
            }

        }
    }

    /** @param array<string,Patient> $patients */
    private function createTriage(array $patients): void
    {
        $rows = [
            ['ahmet', 'chest', 'Göğüs Ağrısı / Basınç', 'Kardiyoloji', 'moderate', 'few_days', 'moderate', ['exertion' => 'yes', 'radiates' => 'no'], 22],
            ['ahmet', 'head', 'Baş Ağrısı / Nörolojik Belirtiler', 'Nöroloji', 'low', 'week_plus', 'mild', ['chronic' => 'yes'], 9],
            ['selma', 'skin', 'Cilt Şikayetleri', 'Dermatoloji', 'low', 'few_days', 'mild', ['mild' => 'yes'], 12],
            ['can', 'back', 'Bel / Sırt Ağrısı', 'Ortopedi', 'moderate', 'few_days', 'moderate', ['movement' => 'yes', 'radiating_leg' => 'yes'], 13],
            ['can', 'chest', 'Göğüs Ağrısı / Basınç', 'Kardiyoloji', 'critical', 'new', 'severe', ['exertion' => 'yes', 'radiates' => 'yes'], 1],
        ];

        foreach ($rows as [$p, $key, $label, $specialty, $urgency, $duration, $severity, $answers, $daysAgo]) {
            TriageResult::create([
                'patient_id' => $patients[$p]->id,
                'category_key' => $key,
                'category_label' => $label,
                'specialty' => $specialty,
                'urgency_level' => $urgency,
                'duration' => $duration,
                'severity' => $severity,
                'answers' => $answers,
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ]);
        }
    }

    /** @param array<string,Patient> $patients */
    private function createWaitlist(array $patients): void
    {
        WaitlistEntry::create([
            'patient_id' => $patients['selma']->id,
            'doctor_id' => 3,
            'status' => 'waiting',
        ]);
    }

    /** Tamamlanmis bazi ziyaretlere muayene notu ekler. Eski notlar 24 saat gectigi icin kilitli (salt okunur) gorunur. */
    /** Ahmet icin duzenli tahliller, ev olcumleri, ilac saatleri ve bir cocuk kaydi. */
    private function createCareData(array $patients): void
    {
        $ahmet = $patients['ahmet'];

        foreach (['LDL Kolesterol' => [168, 151, 139, 124], 'Açlık Kan Şekeri' => [112, 108, 101, 96]] as $test => $values) {
            foreach ($values as $i => $value) {
                $day = today()->subDays([330, 230, 130, 40][$i]);
                LabResult::create(['patient_id' => $ahmet->id, 'doctor_id' => 14, 'test_name' => $test, 'result' => $value . ' mg/dL', 'tested_at' => $day, 'created_at' => $day, 'updated_at' => $day]);
            }
        }

        $pressure = [[148, 94], [145, 92], [150, 95], [142, 90], [138, 88], [141, 89], [136, 86], [134, 85], [137, 87], [131, 83], [133, 84], [128, 82]];
        foreach ($pressure as $i => [$high, $low]) {
            $this->measure($ahmet, 'pressure', $high, $low, null, today()->subDays(34 - $i * 3)->setTime(8, 30));
        }
        foreach ([104, 142, 99, 97, 131, 95] as $i => $value) {
            $this->measure($ahmet, 'glucose', $value, null, in_array($i, [1, 4], true) ? 'after_meal' : 'fasting', today()->subDays(26 - $i * 5)->setTime(in_array($i, [1, 4], true) ? 14 : 8, 0));
        }
        foreach ([85.4, 84.6, 84.1, 83.0, 82.4, 82.0] as $i => $value) {
            $this->measure($ahmet, 'weight', $value, null, null, today()->subDays(71 - $i * 14)->setTime(9, 0));
        }

        $items = PrescriptionItem::whereHas('prescription.appointment', fn ($q) => $q->where('patient_id', $ahmet->id))->orderBy('id')->take(1)->get();
        foreach ($items as $item) {
            $plan = MedicationPlan::create(['patient_id' => $ahmet->id, 'prescription_item_id' => $item->id, 'name' => $item->medicine_name, 'dosage' => $item->dosage, 'times' => ['09:00'], 'starts_on' => today()->subDays(19)]);
            foreach ([6, 5, 4, 2, 1] as $ago) {
                $due = today()->subDays($ago)->setTime(9, 0);
                MedicationDose::create(['medication_plan_id' => $plan->id, 'due_at' => $due, 'taken_at' => $due->copy()->addMinutes(12)]);
            }
        }

        // Doktor ekranlari: takip gereken bir hasta ve iki sablon.
        $this->measure($patients['zeynep'], 'pressure', 154, 96, null, today()->subDays(2)->setTime(20, 0));
        DoctorTemplate::create(['doctor_id' => 3, 'type' => 'note', 'name' => 'Tansiyon kontrolü', 'content' => ['chief_complaint' => 'Tansiyon kontrolü.', 'findings' => 'Kalp sesleri doğal, ödem yok.', 'diagnosis' => 'Hipertansiyon', 'plan' => 'Tuzsuz beslenme, evde günlük ölçüm. Bir ay sonra kontrol.']]);
        DoctorTemplate::create(['doctor_id' => 3, 'type' => 'prescription', 'name' => 'Tansiyon başlangıç', 'content' => ['medicines' => [['name' => 'Amlodipin 5 mg', 'dosage' => 'Günde 1 tablet, sabah']]]]);

        FamilyAccounts::create($ahmet, ['name' => 'Elif Yıldırım', 'tc_no' => '10000000011', 'birth_date' => today()->subYears(6)->subMonths(3)->toDateString(), 'gender' => 'female', 'blood_type' => 'A+']);
    }

    private function measure(Patient $patient, string $type, float $value, ?float $value2, ?string $context, Carbon $at): void
    {
        Measurement::create(['patient_id' => $patient->id, 'type' => $type, 'value' => $value, 'value2' => $value2, 'context' => $context, 'measured_at' => $at]);
    }

    private function createEncounters(): void
    {
        $notes = [
            'ahmet|3|-20' => ['Efor sırasında göğüste sıkışma hissi.', 'Tansiyon 140/90, EKG normal sinüs ritmi.', 'Hipertansiyon, efor anjinası açısından takip', 'Mevcut ilaç sürdürülecek. İki hafta sonra kontrol.'],
            'ahmet|11|-12' => ['Uzun süredir geçmeyen öksürük.', 'Akciğer sesleri doğal, göğüs röntgeni temiz.', 'Üst solunum yolu irritasyonu', 'Bol sıvı. Şikayet sürerse kontrol.'],
            'ahmet|4|-7' => ['Sık tekrarlayan baş ağrısı.', 'Nörolojik muayene normal, MR bulguları normal.', 'Gerilim tipi baş ağrısı', 'Düzenli uyku ve su tüketimi. Gerekirse tekrar başvuru.'],
            'selma|5|-10' => ['Kolda kaşıntılı kızarıklık.', 'Egzamaya uygun kuru, hafif kızarık plaklar.', 'Atopik egzama', 'Nemlendirici ve krem tedavisi. Üç hafta sonra kontrol.'],
            'selma|7|-4' => ['Gözlerde kuruluk ve yanma.', 'Göz dibi normal, gözyaşı yetersizliği.', 'Kuru göz sendromu', 'Suni gözyaşı damlası. Ekran molası önerildi.'],
            'zeynep|8|-8' => ['Çocukta ateş ve halsizlik.', 'Boğaz hafif kızarık, akciğer sesleri doğal.', 'Viral üst solunum yolu enfeksiyonu', 'İstirahat ve sıvı. Üç günde düzelmezse tekrar başvuru.'],
        ];

        foreach ($this->visits as [$plan, $appointment]) {
            $key = $plan['p'] . '|' . $plan['doctor'] . '|' . $plan['days'];

            if ($plan['status'] !== 'completed' || ! isset($notes[$key])) {
                continue;
            }

            [$complaint, $findings, $diagnosis, $followUp] = $notes[$key];
            $at = $appointment->scheduled_at->copy()->addHour();

            Encounter::create([
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $appointment->doctor_id,
                'chief_complaint' => $complaint,
                'findings' => $findings,
                'diagnosis' => $diagnosis,
                'plan' => $followUp,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /** Bir resmi tatil ve bir doktor izni; hicbir demo randevusuyla cakismazlar. */
    private function createTimeOff(): void
    {
        $holiday = Carbon::now()->startOfDay()->addDays(10);

        TimeOff::create([
            'doctor_id' => null,
            'starts_on' => $holiday->toDateString(),
            'ends_on' => $holiday->toDateString(),
            'reason' => 'Örnek resmi tatil',
        ]);

        TimeOff::create([
            'doctor_id' => 8,
            'starts_on' => Carbon::now()->startOfDay()->addDays(8)->toDateString(),
            'ends_on' => Carbon::now()->startOfDay()->addDays(9)->toDateString(),
            'reason' => 'Yıllık izin',
        ]);
    }

    /** @param array<string,Patient> $patients */
    private function createNotifications(array $patients): void
    {
        $admin = User::where('role', 'admin')->first();
        $fmt = fn (Appointment $appointment) => $appointment->scheduled_at->format('d.m.Y H:i');

        foreach ($this->visits as [$plan, $appointment]) {
            $patientUser = $patients[$plan['p']]->user;
            $doctorUser = Doctor::find($plan['doctor'])?->user;

            if ($plan['status'] === 'confirmed' && $appointment->scheduled_at->isFuture()) {
                Notify::user($doctorUser, 'appointment_new', ['name' => $patientUser->name, 'date' => $fmt($appointment)], '/dashboard');
            }

            if ($plan['p'] === 'ahmet' && $plan['doctor'] === 14 && $plan['status'] === 'completed') {
                Notify::user($patientUser, 'appointment_completed', ['name' => $doctorUser->name, 'date' => $fmt($appointment)], '/dashboard');
            }

            if ($plan['p'] === 'ahmet' && $plan['doctor'] === 6 && $plan['status'] === 'cancelled') {
                Notify::user($patientUser, 'appointment_cancelled', ['name' => $doctorUser->name, 'date' => $fmt($appointment)], '/dashboard');
                $patientUser->notifications()->latest()->first()?->markAsRead();
            }
        }

        $critical = TriageResult::where('urgency_level', 'critical')->latest('id')->first();

        if ($critical) {
            $params = ['name' => $critical->patient->user->name, 'category_key' => $critical->category_key];

            Notify::user($admin, 'triage_critical', $params, route('admin.dashboard', [], false));

            foreach ($this->visits as [$plan, $appointment]) {
                if ($appointment->patient_id === $critical->patient_id && $plan['status'] === 'confirmed' && $appointment->scheduled_at->isFuture()) {
                    Notify::user(Doctor::find($plan['doctor'])?->user, 'triage_critical', $params, route('doctor.patient-history', $critical->patient_id, false));
                }
            }
        }
    }

    /** Denetim kaydi sayfasi bos gorunmesin diye birkac ornek satir (kullanici ve rol bilgisiyle). */
    private function createAuditSamples(array $patients): void
    {
        $admin = User::where('role', 'admin')->first();

        $row = fn (?User $user, string $action, string $subject, int $id, ?array $changes, CarbonInterface $at) => AuditLog::create([
            'user_id' => $user?->id,
            'actor_role' => $user?->role,
            'action' => $action,
            'subject_type' => $subject,
            'subject_id' => $id,
            'changes' => $changes,
            'ip' => '127.0.0.1',
            'created_at' => $at,
        ]);

        $row($admin, 'created', 'doctor', 3, null, now()->subDays(45));
        $row($admin, 'created', 'doctor', 14, null, now()->subDays(45));

        foreach ($this->visits as [$plan, $appointment]) {
            if ($plan['p'] !== 'ahmet' || $plan['doctor'] !== 3 || $plan['days'] !== -20) {
                continue;
            }

            $patientUser = $patients['ahmet']->user;
            $doctorUser = Doctor::find(3)->user;
            $at = $appointment->scheduled_at;

            $row($patientUser, 'created', 'appointment', $appointment->id, null, $at->copy()->subDays(3));
            $row($doctorUser, 'updated', 'appointment', $appointment->id, ['status' => ['confirmed', 'completed']], $at->copy()->addHour());

            $invoice = Invoice::where('appointment_id', $appointment->id)->first();

            if ($invoice) {
                $row($doctorUser, 'created', 'invoice', $invoice->id, null, $at->copy()->addHour());
                $row($patientUser, 'updated', 'invoice', $invoice->id, ['status' => ['unpaid', 'paid']], $at->copy()->addDay());
            }
        }
    }
}
