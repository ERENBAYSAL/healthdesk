<?php

namespace App\Support\Assistant;

/** Asistanin sozluğu. Butun kelimeler sadelestirilmis (Turkce harfsiz, kucuk) yazilir. */
class Knowledge
{
    /** Tek basina bile acil yanit gerektiren ifadeler. */
    public const EMERGENCY = [
        'nefes alamiyor', 'nefesim kesil', 'kalp krizi', 'gogsum sikis', 'gogsumde baski', 'bayildi', 'bilincini kaybet', 'felc', 'yuzum kaydi', 'cok kaniyor', 'kanama durmuyor',
        'zehirlen', 'intihar', 'kendimi oldur', 'olmek istiyorum', 'canima kiy', 'nobet geciriyor', 'acil durum', 'ambulans',
        'cant breathe', 'can t breathe', 'cannot breathe', 'heart attack', 'chest pressure', 'unconscious', 'stroke', 'bleeding heavily', 'poisoned', 'suicid', 'kill myself', 'want to die', 'emergency', 'ambulance',
    ];

    /** Sikayet -> bolum. Yonlendirmedir, teshis degildir. */
    public const SYMPTOMS = [
        'Kardiyoloji' => ['carpinti', 'kalbim', 'tansiyon', 'gogus agrisi', 'gogsum agriyor', 'palpitation', 'blood pressure', 'chest pain'],
        'Nöroloji' => ['bas agrisi', 'basim agriyor', 'migren', 'bas donmesi', 'basim donuyor', 'unutkanlik', 'uyusma', 'headache', 'migraine', 'dizz', 'numbness'],
        'Dermatoloji' => ['sivilce', 'akne', 'egzama', 'kasinti', 'kasiniyor', 'dokuntu', 'ben takibi', 'sac dokulmesi', 'mantar', 'acne', 'rash', 'itch', 'eczema', 'hair loss'],
        'Ortopedi' => ['bel agrisi', 'belim agriyor', 'boyun agrisi', 'boynum agriyor', 'diz agrisi', 'dizim agriyor', 'omuz agrisi', 'omzum agriyor', 'eklem', 'burkul', 'kirik', 'back pain', 'knee', 'neck pain', 'sprain'],
        'Göz Hastalıkları' => ['gozum agriyor', 'goz agrisi', 'bulanik gor', 'goz kizar', 'gozum kizar', 'gozluk', 'lens', 'blurry', 'eye pain', 'red eye'],
        'Kulak Burun Boğaz Hastalıkları' => ['bogaz agrisi', 'bogazim agriyor', 'kulak agrisi', 'kulagim agriyor', 'sinuzit', 'burun tikan', 'horlama', 'isitme', 'sore throat', 'earache', 'sinus', 'snoring'],
        'Göğüs Hastalıkları' => ['oksuruk', 'oksuruyorum', 'astim', 'balgam', 'hirilti', 'cough', 'asthma', 'wheez'],
        'Gastroenteroloji' => ['mide', 'midem', 'reflu', 'gastrit', 'ishal', 'kabiz', 'hazimsiz', 'karin agrisi', 'karnim agriyor', 'stomach', 'reflux', 'diarrhea', 'constipat'],
        'Üroloji' => ['idrar', 'bobrek tasi', 'prostat', 'urine', 'urinary', 'kidney stone'],
        'Çocuk Sağlığı ve Hastalıkları' => ['cocugum', 'bebegim', 'kizim hasta', 'oglum hasta', 'my child', 'my baby', 'my son', 'my daughter'],
        'Genel Cerrahi' => ['fitik', 'safra kesesi', 'hemoroid', 'basur', 'hernia', 'gallbladder'],
        'Dahiliye' => ['halsiz', 'yorgunluk', 'ates', 'atesim', 'grip', 'seker hastaligi', 'diyabet', 'tiroit', 'kolesterol', 'kansizlik', 'fatigue', 'fever', 'flu', 'diabetes', 'thyroid'],
    ];

    /** Vucut bolgesi -> bolum; yaninda bir agri sozcugu gecerse sikayet sayilir ("basim cok agriyor"). */
    public const BODY = [
        'Nöroloji' => ['basim', 'my head'],
        'Göz Hastalıkları' => ['gozum', 'gozlerim', 'my eye'],
        'Kulak Burun Boğaz Hastalıkları' => ['kulagim', 'kulaklarim', 'bogazim', 'burnum', 'my ear', 'my throat'],
        'Kardiyoloji' => ['gogsum', 'my chest'],
        'Ortopedi' => ['belim', 'sirtim', 'boynum', 'dizim', 'dizlerim', 'omzum', 'bacagim', 'kolum', 'ayagim', 'elim', 'my back', 'my leg', 'my arm', 'my foot', 'my shoulder'],
        'Gastroenteroloji' => ['karnim', 'my belly'],
        'Üroloji' => ['bobregim', 'my kidney'],
    ];

    public const PAIN = ['agri', 'aci', 'sizli', 'sizla', 'sanci', 'yaniyor', 'batiyor', 'tutuldu', 'sisti', 'hurt', 'pain', 'ache', 'sore'];

    /** Kisaltmalar ve sik yazim hatalari. */
    public const SHORTHAND = ['zmn' => 'zaman', 'nzmn' => 'ne zaman', 'slm' => 'selam', 'mrb' => 'merhaba', 'nbr' => 'naber', 'tsk' => 'tesekkurler', 'rndv' => 'randevu', 'dr' => 'doktor', 'varmi' => 'var mi', 'yokmu' => 'yok mu', 'sagol' => 'sag ol'];

    /** "Nasil yapilir" sorulari kisisel veri degil, anlatim ister. */
    public const HOW_TO = ['nasil', 'nereden', 'nerede', 'indir', 'how', 'where', 'download'];

    /** Dil dosyalarindaki tetikleyicilere ek, kisisel veri isteyen kisa soyleyisler. */
    public const PERSONAL = [
        'today_medicines' => ['bugunku ilac', 'ilac saat', 'ilacimi ne zaman', 'ilaclarimi ne zaman', 'hangi ilaci ne zaman', 'ilacimi aldim mi', 'todays medicine', 'when do i take'],
        'last_measurements' => ['tansiyonum', 'sekerim', 'kan sekerim', 'kilom', 'olcumlerim', 'son olcum', 'my blood pressure', 'my blood sugar', 'my weight'],
        'next_appointment' => ['randevum ne zaman', 'randevum var', 'randevum kacta', 'randevum saat', 'randevularim', 'siradaki randevum', 'ne zaman gelecegim', 'when is my appointment', 'my appointments'],
        'last_lab_result' => ['tahlilim', 'tahlillerim', 'tahlil sonucum', 'sonucum cikti', 'sonuclarim', 'my test result', 'my lab'],
        'last_prescription' => ['ilaclarim', 'ilacim', 'recetem', 'recetelerim', 'hangi ilac', 'my prescription', 'my medic'],
        'pending_invoice' => ['borcum', 'odenmemis', 'faturam', 'faturalarim', 'ne kadar odeyecegim', 'owe', 'unpaid', 'my invoice'],
        'my_doctors' => ['hangi doktorlara', 'doktorlarim', 'gittigim doktor', 'my doctors'],
        'today_appointments' => ['bugunku hasta', 'bugun kac', 'bugunku randevu'],
        'next_appointment_doctor' => ['siradaki hasta', 'sonraki hasta', 'next patient'],
        'monthly_revenue' => ['gelir', 'ciro', 'kazandik', 'kazanc', 'revenue'],
        'top_doctor' => ['en cok tercih', 'en populer', 'en yogun doktor', 'most booked'],
    ];

    /** Pencerede gosterilen hazir sorular => yanit anahtari. */
    public const CHIPS = [
        'chip_next' => 'next_appointment',
        'chip_labs' => 'last_lab_result',
        'chip_debt' => 'pending_invoice',
        'chip_today' => 'today_appointments',
        'chip_next_patient' => 'next_appointment_doctor',
        'chip_revenue' => 'monthly_revenue',
        'chip_top_doctor' => 'top_doctor',
    ];

    /** SSS sirasi => dil dosyasindaki anahtar kelimelere ek soyleyisler. */
    public const FAQ_PHRASES = [
        2 => ['onaylandi ne', 'bekliyor ne'],
        10 => ['ingilizce yap', 'almanca yap', 'dili ingilizce', 'ingilizceye', 'dil degis'],
        16 => ['recete nasil', 'recete yaz'],
        42 => ['doktor iptal', 'doktorum iptal', 'doktor gelmez'],
    ];

    /** Bolum adinin gunluk soylenisleri. */
    public const SPECIALTY_WORDS = [
        'Kardiyoloji' => ['kardiyoloji', 'kardiyolog', 'kalp doktor', 'cardiolog'],
        'Nöroloji' => ['noroloji', 'norolog', 'beyin doktor', 'neurolog'],
        'Dermatoloji' => ['dermatoloji', 'dermatolog', 'cildiye', 'cilt doktor', 'dermatolog'],
        'Ortopedi' => ['ortopedi', 'ortopedist', 'orthop'],
        'Göz Hastalıkları' => ['goz hastaliklari', 'goz doktor', 'goz bolum', 'goz randevu', 'gozcu', 'eye doctor', 'ophthalmolog'],
        'Çocuk Sağlığı ve Hastalıkları' => ['cocuk doktor', 'cocuk sagligi', 'cocuk hastaliklari', 'cocuk bolum', 'pediatri', 'pediatric'],
        'Gastroenteroloji' => ['gastroenteroloji', 'gastroenterolog', 'gastro', 'mide doktor'],
        'Göğüs Hastalıkları' => ['gogus hastaliklari', 'gogus doktor', 'gogus bolum', 'pulmonolog'],
        'Üroloji' => ['uroloji', 'urolog'],
        'Genel Cerrahi' => ['genel cerrahi', 'cerrah', 'general surg'],
        'Dahiliye' => ['dahiliye', 'ic hastaliklari', 'dahiliyeci', 'internal medicine'],
        'Kulak Burun Boğaz Hastalıkları' => ['kulak burun', 'kbb', 'kulak doktor', 'burun doktor', 'bogaz doktor', 'ent doctor'],
    ];

    public const AVAILABILITY = ['bos', 'musait', 'uygun saat', 'uygun gun', 'saat var', 'yer var', 'en yakin', 'en erken', 'hangi saat', 'available', 'free slot', 'free time', 'earliest', 'opening'];

    public const CANCEL = ['iptal', 'vazgec', 'cancel'];

    public const LIST_WORDS = ['kim', 'kimler', 'liste', 'hangi doktor', 'doktorlar', 'doktorunuz', 'who', 'list', 'doctors', 'which doctor'];

    /** SSS sirasi => [rota adi, dugme yazisinin ceviri anahtari]. */
    public const FAQ_LINKS = [
        0 => ['appointments.book', 'nav.book_appointment'],
        1 => ['dashboard', 'nav.panel'],
        2 => ['dashboard', 'nav.panel'],
        3 => ['medical-records', 'nav.medical_records'],
        4 => ['medical-records', 'nav.medical_records'],
        5 => ['profile.edit', 'nav.profile'],
        6 => ['profile.edit', 'nav.profile'],
        7 => ['patient.profile.show', 'nav.health_profile'],
        8 => ['patient.visits', 'visits.title'],
        9 => ['triage.create', 'nav.quick_assessment'],
        11 => ['doctors.index', 'nav.our_doctors'],
        12 => ['medical-records', 'nav.medical_records'],
        13 => ['medical-records', 'nav.medical_records'],
        14 => ['doctor.calendar', 'nav.weekly_calendar'],
        15 => ['doctor.appointments', 'dashboard.my_appointments'],
        16 => ['doctor.appointments', 'dashboard.my_appointments'],
        17 => ['doctor.appointments', 'dashboard.my_appointments'],
        18 => ['admin.patients', 'nav.patients'],
        19 => ['admin.doctors', 'nav.doctors'],
        20 => ['admin.appointments', 'nav.appointments'],
        28 => ['profile.edit', 'nav.profile'],
        29 => ['profile.edit', 'nav.profile'],
    ];

    public const DOCTOR_FAQS = [14, 15, 16, 17];

    public const ADMIN_FAQS = [18, 19, 20];

    public const EMERGENCY_FAQ = 31;

    /** Kisisel yanit => [rota, dugme yazisi]. */
    public const DATA_LINKS = [
        'last_payment_date' => ['patient.visits', 'visits.title'],
        'appointment_history' => ['patient.visits', 'visits.title'],
        'last_prescription' => ['medical-records', 'nav.medical_records'],
        'last_lab_result' => ['medical-records', 'nav.medical_records'],
        'total_paid' => ['patient.visits', 'visits.title'],
        'my_doctors' => ['doctors.index', 'nav.our_doctors'],
        'next_appointment' => ['dashboard', 'nav.panel'],
        'today_appointments' => ['doctor.calendar', 'nav.weekly_calendar'],
        'week_appointments' => ['doctor.calendar', 'nav.weekly_calendar'],
        'next_appointment_doctor' => ['doctor.appointments', 'dashboard.my_appointments'],
        'system_overview' => ['admin.dashboard', 'nav.panel'],
        'monthly_revenue' => ['admin.payments', 'admin.payments_title'],
        'top_doctor' => ['admin.doctors', 'nav.doctors'],
        'new_patients_week' => ['admin.patients', 'nav.patients'],
    ];
}
