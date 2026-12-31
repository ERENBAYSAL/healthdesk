<?php

return [
    'dynamic' => [
        'last_payment_date' => 'En son :date tarihinde ödeme yaptınız.',
        'last_payment_date_none' => 'Henüz bir ödeme kaydınız bulunmuyor.',
        'appointment_history' => 'Son randevularınız:\\n:list',
        'appointment_history_none' => 'Henüz hiç randevunuz bulunmuyor.',
        'last_prescription' => 'Son reçeteniz (:date): :items',
        'last_prescription_none' => 'Herhangi bir reçeteniz bulunmuyor.',
        'last_lab_result' => 'Son tahlil sonucunuz: :test — :result (:date)',
        'last_lab_result_none' => 'Herhangi bir tahlil sonucunuz bulunmuyor.',
        'total_paid' => 'Şimdiye kadar toplam :amount ₺ ödeme yaptınız.',
        'my_doctors' => 'Randevu aldığınız doktorlar: :list',
        'my_doctors_none' => 'Henüz hiçbir doktorla randevunuz olmadı.',
        'week_appointments' => 'Bu hafta toplam :count randevunuz var.',
        'total_patients' => 'Toplam :count farklı hastaya baktınız.',
        'completion_rate' => 'Randevularınızın %:rate kadarı tamamlandı.',
        'monthly_revenue' => 'Bu ay toplam :amount ₺ gelir elde edildi.',
        'top_doctor' => 'En çok randevu alan doktor: Dr. :name (:count randevu).',
        'top_doctor_none' => 'Henüz yeterli randevu verisi bulunmuyor.',
        'new_patients_week' => 'Bu hafta :count yeni hasta kaydoldu.',
        'next_appointment' => 'Bir sonraki randevunuz :date tarihinde, saat :time, Dr. :doctor ile.',
        'next_appointment_none' => 'Yaklaşan bir randevunuz bulunmuyor.',
        'appointment_count' => 'Toplam :count randevunuz var.',
        'pending_invoice' => 'Ödenmemiş :count faturanız var. Ödemek için "Geçmiş Ziyaretlerim" sekmesinde ilgili ziyaretin yanındaki "Öde" butonunu kullanabilirsiniz.',
        'pending_invoice_none' => 'Ödenmemiş bir faturanız bulunmuyor.',
        'today_appointments' => 'Bugün toplam :count randevunuz var.',
        'next_appointment_doctor' => 'Sıradaki randevunuz :date tarihinde, saat :time, hasta :patient ile.',
        'system_overview' => 'Şu anda sistemde :patients hasta, :doctors doktor ve :pending bekleyen randevu bulunuyor.',
    ],
    'dynamic_triggers' => [
        'last_payment_date' => [
            0 => 'en son ne zaman ödeme yaptım',
            1 => 'son ödeme tarihim',
            2 => 'ne zaman ödedim',
        ],
        'appointment_history' => [
            0 => 'geçmiş randevularım',
            1 => 'randevu geçmişim',
            2 => 'önceki randevularım',
        ],
        'last_prescription' => [
            0 => 'son reçetem',
            1 => 'en son reçetem',
            2 => 'güncel reçetem',
        ],
        'last_lab_result' => [
            0 => 'son tahlil sonucum',
            1 => 'en son tahlilim',
            2 => 'güncel tahlil sonucum',
        ],
        'total_paid' => [
            0 => 'toplam ne kadar ödedim',
            1 => 'ne kadar ödedim',
            2 => 'toplam ödemem',
        ],
        'my_doctors' => [
            0 => 'hangi doktorlarla randevum var',
            1 => 'doktorlarım kimler',
        ],
        'week_appointments' => [
            0 => 'bu hafta kaç randevum var',
            1 => 'haftalık randevu sayım',
        ],
        'total_patients' => [
            0 => 'kaç hastaya baktım',
            1 => 'toplam hasta sayım',
        ],
        'completion_rate' => [
            0 => 'tamamlanma oranım',
            1 => 'randevu tamamlanma yüzdem',
        ],
        'monthly_revenue' => [
            0 => 'bu ay ne kadar gelir',
            1 => 'aylık gelir',
            2 => 'bu ayki kazanç',
        ],
        'top_doctor' => [
            0 => 'en çok tercih edilen doktor',
            1 => 'en popüler doktor',
        ],
        'new_patients_week' => [
            0 => 'bu hafta kaç yeni hasta',
            1 => 'yeni kayıt olan hasta sayısı',
        ],
        'next_appointment' => [
            0 => 'bir sonraki randevum',
            1 => 'sonraki randevum ne zaman',
            2 => 'yaklaşan randevum',
            3 => 'randevum ne zaman',
        ],
        'appointment_count' => [
            0 => 'kaç randevum var',
            1 => 'randevu sayım',
            2 => 'toplam randevum',
        ],
        'pending_invoice' => [
            0 => 'ödenmemiş faturam',
            1 => 'borcum var mı',
            2 => 'ödemem gereken fatura',
        ],
        'today_appointments' => [
            0 => 'bugün kaç randevum var',
            1 => 'bugün kaç hastam var',
            2 => 'bugünkü randevularım',
        ],
        'next_appointment_doctor' => [
            0 => 'sıradaki randevum',
            1 => 'bir sonraki hastam',
            2 => 'sonraki randevum ne zaman',
        ],
        'system_overview' => [
            0 => 'sistemde kaç hasta var',
            1 => 'genel durum',
            2 => 'kaç doktor var',
        ],
    ],
    'title' => 'HealthDesk Asistan',
    'placeholder' => 'Bir soru yazın...',
    'greeting' => 'Merhaba! Randevu, reçete, tahlil sonuçları, doktor takvimi, admin işlemleri ve daha fazlası hakkında sorularınızı yanıtlayabilirim.',
    'fallback' => 'Bu konuda size doğrudan yardımcı olamadım. Randevu, reçete, tahlil sonuçları, şifre, fatura, sağlık profili, dil ayarları, doktor takvimi veya admin işlemleri hakkında sorabilirsiniz.',
    'send' => 'Gönder',
    'typing' => 'Yazıyor...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'randevu al',
                1 => 'randevu nasıl',
                2 => 'randevu oluştur',
                3 => 'nasıl randevu',
                4 => 'yeni randevu',
            ],
            'answer' => 'Randevu almak için şu adımları izleyin:
1. Sol menüden "Randevu Al" sekmesine tıklayın.
2. Önce bir bölüm (uzmanlık alanı) seçin.
3. O bölümdeki doktorlardan birini seçin.
4. Bir gün ve ardından bir saat seçin. Her adımda "Geri" ile önceki adıma dönebilirsiniz.
5. "Randevu Al" butonuyla onaylayın.
Randevunuz oluşturulduğunda otomatik olarak onaylanır ve Panel sayfasında "Onaylandı" durumunda görünür.',
        ],
        1 => [
            'keywords' => [
                0 => 'randevu iptal',
                1 => 'iptal et',
                2 => 'randevumu iptal',
                3 => 'randevuyu iptal',
            ],
            'answer' => 'Randevunuzu iptal etmek için:
1. Panelim sayfasına gidin.
2. İptal etmek istediğiniz randevunun kartını bulun.
3. Kartın üzerindeki "Randevuyu İptal Et" butonuna tıklayın.
İptal işlemi anında uygulanır ve doktorunuza bildirilir. Tamamlanmış randevular iptal edilemez.',
        ],
        2 => [
            'keywords' => [
                0 => 'randevu durum',
                1 => 'bekliyor ne demek',
                2 => 'onaylandı ne demek',
                3 => 'durum ne anlama',
            ],
            'answer' => 'Randevu durumları şu anlama gelir:
• Onaylandı: Randevunuz oluşturuldu ve kesinleşti; belirlenen saatte kliniğe gelmeniz yeterli.
• Tamamlandı: Muayene gerçekleşti; reçete, fatura veya lab sonucu eklenmiş olabilir.
• İptal Edildi: Randevu iptal edilmiş, geçerliliği kalmadı.
• Hasta Gelmedi: Randevuya katılım olmadı; bu durumda 7 gün boyunca yeni randevu alınamaz.
• Bekliyor: Yalnızca eski kayıtlarda görülebilir; onay bekleyen randevu anlamına gelir.',
        ],
        3 => [
            'keywords' => [
                0 => 'reçete',
                1 => 'ilaç',
                2 => 'ilaçlarım',
            ],
            'answer' => 'Reçetelerinizi görmek için iki yol var:
1. Panelim sayfasındaki ilgili randevu kartına tıklayarak o randevuya ait reçeteyi görebilirsiniz.
2. Sol menüden "Tıbbi Geçmişim" sekmesine giderek tüm reçetelerinizin toplu listesine ulaşabilirsiniz.
Her reçetede ilaç adı, dozaj ve kullanım talimatı yer alır.',
        ],
        4 => [
            'keywords' => [
                0 => 'tahlil',
                1 => 'lab sonuç',
                2 => 'laboratuvar',
            ],
            'answer' => 'Tahlil sonuçlarınıza ulaşmak için:
1. Sol menüden "Tıbbi Geçmişim" sekmesine gidin.
2. "Laboratuvar Sonuçlarım" bölümünde tüm testlerinizi tarih sırasına göre görebilirsiniz.
Doktorunuz test sonucunu eklediğinde otomatik olarak burada listelenir; bazı sonuçlar için ayrıca PDF rapor da oluşturulur.',
        ],
        5 => [
            'keywords' => [
                0 => 'şifremi unuttum',
                1 => 'parola',
                2 => 'şifre sıfırla',
            ],
            'answer' => 'Şifrenizi sıfırlamak için:
1. Giriş sayfasında "Şifremi Unuttum" bağlantısına tıklayın.
2. Kayıtlı e-posta adresinizi girin.
3. E-postanıza gelen bağlantıya tıklayıp yeni şifrenizi belirleyin.
Bağlantı gelmezse spam/gereksiz klasörünü kontrol etmenizi öneririm.',
        ],
        6 => [
            'keywords' => [
                0 => 'profil',
                1 => 'bilgilerimi güncelle',
                2 => 'profili düzenle',
            ],
            'answer' => 'Genel profil bilgilerinizi (isim, telefon, adres) güncellemek için:
1. Sağ üstteki profil ikonuna tıklayın.
2. Açılan menüden "Profil" seçeneğine gidin.
3. Bilgilerinizi güncelleyip kaydedin.
Sağlık bilgilerinizi güncellemek için ayrı olarak "Sağlık Profilim" sekmesini kullanmanız gerekir.',
        ],
        7 => [
            'keywords' => [
                0 => 'sağlık profili',
                1 => 'kan grubu',
                2 => 'alerji',
                3 => 'kronik hastalık',
            ],
            'answer' => 'Sağlık profilinizde kan grubu, boy/kilo, kronik hastalıklar/alerjiler, kullandığınız ilaçlar, geçmiş ameliyatlar, aile sağlık geçmişi ve acil durum kişisi gibi bilgileri girebilirsiniz. Bunu güncellemek için sol menüden "Sağlık Profilim" sekmesine gidip formu doldurun ve kaydedin. Bu bilgiler doktorlarınızın sizi daha iyi değerlendirmesine yardımcı olur.',
        ],
        8 => [
            'keywords' => [
                0 => 'fatura',
                1 => 'ödeme',
                2 => 'ücret',
            ],
            'answer' => 'Randevunuz tamamlandığında, doktorun muayene ücretine göre faturanız otomatik oluşturulur. Faturaları ve ödeme durumunu şuradan takip edebilirsiniz:
• "Geçmiş Ziyaretlerim" sekmesinde her ziyaretin yanında "Ödendi" etiketi ya da "Öde" butonu görünür.
• "Tıbbi Geçmişim" sekmesindeki "Faturalarım" bölümünde tüm faturalarınız listelenir.
"Öde" butonuna tıkladığınızda ödeme ekranı açılır; burada toplam tutarı, SGK kapsamındaysanız SGK\'nın karşıladığı kısmı ve sizin ödeyeceğiniz tutarı görür, kart bilgilerinizle online ödeme yapabilirsiniz. Ödeme alındığında e-posta ile bilgilendirilirsiniz.',
        ],
        9 => [
            'keywords' => [
                0 => 'hangi doktor',
                1 => 'hangi bölüm',
                2 => 'şikayetim',
                3 => 'ne yapmalıyım',
                4 => 'hızlı değerlendirme',
            ],
            'answer' => 'Hangi uzmanlık alanına gitmeniz gerektiğinden emin değilseniz "Hızlı Değerlendirme" özelliğini kullanabilirsiniz:
1. Sol menüden "Hızlı Değerlendirme" sekmesine gidin.
2. Şikayet kategorinizi seçin: Göğüs Ağrısı / Basınç, Karın Ağrısı, Baş Ağrısı / Nörolojik Belirtiler, Bel / Sırt Ağrısı, Genel / Belirsiz Şikayetler, Çocuk Sağlığı (0-18 yaş), Göz Şikayetleri, Cilt Şikayetleri, Kulak Burun Boğaz Şikayetleri.
3. Kategoriye özel evet/hayır sorularını yanıtlayın.
4. Şikayetinizin süresi ve şiddetini belirtin.
5. Size önerilen uzmanlık alanını, aciliyet seviyesini, "şimdi ne yapmalısınız" önerilerini ve o alandaki doktorları görün.
Bazı ciddi belirtilere (örneğin göğüs ağrısının koldan yayılması ya da ani görme kaybı) evet derseniz, diğer cevaplarınız ne olursa olsun sonuç acil olarak gösterilir. Sonuç kaydedilir ve ortak randevunuz olan doktorlar görebilir. Bu bir tıbbi teşhis değildir, yalnızca yönlendirme amaçlıdır.',
        ],
        10 => [
            'keywords' => [
                0 => 'dil değiştir',
                1 => 'dili değiştir',
                2 => 'language',
                3 => 'türkçe yap',
            ],
            'answer' => 'Uygulama dilini değiştirmek için sağ üstteki dil seçiciye tıklayın ve Türkçe, İngilizce, Almanca, Fransızca, Rusça, Arapça, İspanyolca, İtalyanca, Çince veya Japonca arasından seçim yapın. Seçiminiz otomatik olarak kaydedilir ve tüm sayfalara uygulanır.',
        ],
        11 => [
            'keywords' => [
                0 => 'doktorlarımız',
                1 => 'doktor listesi',
                2 => 'doktor ara',
                3 => 'doktor bul',
            ],
            'answer' => 'Kayıtlı doktorların tam listesini görmek için sol menüden "Doktorlarımız" sekmesine gidin. Burada doktorların uzmanlık alanlarını görebilir, doğrudan randevu alma sayfasına geçebilirsiniz.',
        ],
        12 => [
            'keywords' => [
                0 => 'tıbbi geçmiş',
                1 => 'tıbbi kayıt',
                2 => 'geçmiş kayıtlarım',
            ],
            'answer' => '"Tıbbi Geçmişim" sekmesinde üç bölüm bulunur: Reçetelerim, Laboratuvar Sonuçlarım ve Faturalarım. Buradan geçmiş tüm sağlık kayıtlarınıza tek bir yerden ulaşabilirsiniz. Yeni bir kayıt eklendiğinde menüde bir bildirim rozeti (sayı) belirir.',
        ],
        13 => [
            'keywords' => [
                0 => 'bildirim',
                1 => 'rozet',
                2 => 'sayı ne',
            ],
            'answer' => 'Sol menüdeki "Tıbbi Geçmişim" sekmesinin yanında gördüğünüz turuncu sayı rozeti, henüz incelemediğiniz yeni reçete, lab sonucu veya fatura sayısını gösterir. Sekmeye tıkladığınızda bu bildirim güncellenir.',
        ],
        14 => [
            'keywords' => [
                0 => 'takvim',
                1 => 'müsaitlik ekle',
                2 => 'çalışma saatleri',
                3 => 'doktor takvimi',
            ],
            'answer' => 'Doktorlar çalışma saatlerini kendileri belirlemez; saatler klinik tarafından sabit olarak ayarlanır, bu yüzden müsaitlik eklemeniz gerekmez. Randevularınızı görmek için:
1. Sol menüden "Haftalık Takvim" sekmesine gidin.
2. Üstteki "Önceki Hafta" ve "Sonraki Hafta" düğmeleriyle haftalar arasında geçin.
3. Bir randevuya tıklayarak hastanın geçmişini açın.
Bugünün randevularını sayfanın üstündeki "Bugünün Ajandası" bölümünde görebilirsiniz.',
        ],
        15 => [
            'keywords' => [
                0 => 'hasta geçmişi',
                1 => 'hasta bilgisi',
                2 => 'yapay zeka özetle',
                3 => 'ai özet',
            ],
            'answer' => 'Doktor olarak bir hastanızın detaylı geçmişini görmek için randevu listesinden hastanın ismine tıklayın. Açılan sayfada randevu geçmişi ve lab sonuçları listelenir. Sayfanın üstündeki kartta yer alan "Yapay Zeka ile Özetle" butonuna tıklayarak hastanın geçmiş randevu sayısı, reçete edilen ilaçlar ve son lab sonuçlarının otomatik bir özetini görebilirsiniz.',
        ],
        16 => [
            'keywords' => [
                0 => 'reçete yaz',
                1 => 'reçete oluştur',
            ],
            'answer' => 'Bir hastaya reçete yazmak için, tamamlanmış veya devam eden randevunun detay sayfasına gidip "Reçete Yaz" seçeneğini kullanın. İlaç adı, dozaj ve kullanım talimatlarını girerek kaydedebilirsiniz.',
        ],
        17 => [
            'keywords' => [
                0 => 'lab sonucu ekle',
                1 => 'tahlil ekle',
                2 => 'sonuç gir',
            ],
            'answer' => 'Bir hastanın tahlil sonucunu sisteme eklemek için ilgili randevunun detay sayfasından "Lab Sonucu" seçeneğine gidin, test adını, sonucu ve tarihi girin. Kaydettiğinizde sistem otomatik olarak bir PDF rapor oluşturur ve hastanın hesabına yansıtır.',
        ],
        18 => [
            'keywords' => [
                0 => 'hasta ekle',
                1 => 'yeni hasta',
            ],
            'answer' => 'Admin panelinde yeni bir hasta kaydı oluşturmak için sol menüden "Hastalar" sekmesine gidip "+ Hasta Ekle" butonuna tıklayın. İsim, e-posta, T.C. kimlik no, doğum tarihi, telefon ve geçici şifre girerek kaydı tamamlayın.',
        ],
        19 => [
            'keywords' => [
                0 => 'doktor ekle',
                1 => 'yeni doktor',
            ],
            'answer' => 'Admin panelinde yeni bir doktor kaydı oluşturmak için sol menüden "Doktorlar" sekmesine gidip "+ Doktor Ekle" butonuna tıklayın. İsim, e-posta, uzmanlık alanı ve geçici şifre girerek kaydı tamamlayın.',
        ],
        20 => [
            'keywords' => [
                0 => 'fatura ödendi işaretle',
                1 => 'ödendi olarak işaretle',
                2 => 'admin fatura',
            ],
            'answer' => 'Admin panelinde "Randevular" sekmesine gidin, ilgili randevunun fatura sütununda "Ödendi İşaretle" butonuna tıklayın. Bu işlem faturayı ödenmiş olarak günceller ve hastaya yansır.',
        ],
        21 => [
            'keywords' => [
                0 => 'çıkış yap',
                1 => 'logout',
                2 => 'oturumu kapat',
            ],
            'answer' => 'Hesabınızdan çıkış yapmak için sağ üstteki profil menüsüne tıklayın, açılan listeden "Çıkış Yap" seçeneğine tıklayın.',
        ],
        22 => [
            'keywords' => [
                0 => 'healthdesk nedir',
                1 => 'bu site nedir',
                2 => 'ne işe yarar',
            ],
            'answer' => 'HealthDesk, hastaların randevu alabildiği, reçete ve tahlil sonuçlarını görüntüleyebildiği; doktorların hasta yönetimi yapabildiği; adminlerin de hasta/doktor kayıtlarını ve randevuları yönetebildiği bir hastane yönetim platformudur.',
        ],
        23 => [
            'keywords' => [
                0 => 'merhaba',
                1 => 'selam',
                2 => 'iyi günler',
                3 => 'günaydın',
                4 => 'iyi akşamlar',
            ],
            'answer' => 'Merhaba! Size nasıl yardımcı olabilirim? Randevu, reçete, tahlil sonuçları, sağlık profili ve daha fazlası hakkında soru sorabilirsiniz.',
        ],
        24 => [
            'keywords' => [
                0 => 'nasılsın',
                1 => 'naber',
                2 => 'ne haber',
                3 => 'iyi misin',
            ],
            'answer' => 'İyiyim, teşekkür ederim! Sorularınızı yanıtlamaya hazırım. Size nasıl yardımcı olabilirim?',
        ],
        25 => [
            'keywords' => [
                0 => 'teşekkür ederim',
                1 => 'teşekkürler',
                2 => 'sağ ol',
                3 => 'sağol',
                4 => 'eyvallah',
            ],
            'answer' => 'Rica ederim! Başka bir sorunuz olursa buradayım.',
        ],
        26 => [
            'keywords' => [
                0 => 'görüşürüz',
                1 => 'hoşçakal',
                2 => 'hoşça kal',
                3 => 'bay bay',
                4 => 'iyi günler dilerim',
            ],
            'answer' => 'Görüşmek üzere! İyi günler dilerim.',
        ],
        27 => [
            'keywords' => [
                0 => 'sen kimsin',
                1 => 'robot musun',
                2 => 'yapay zeka mısın',
                3 => 'gerçek bir insan mısın',
            ],
            'answer' => 'Ben HealthDesk\'in dijital asistanıyım — gerçek bir kişi değilim, ama randevu, sağlık kayıtları ve sistemle ilgili sorularınızı elimden geldiğince yanıtlamaya çalışırım.',
        ],
        28 => [
            'keywords' => [
                0 => 'hesabımı sil',
                1 => 'hesabı kapat',
                2 => 'üyelikten çık',
                3 => 'hesap silme',
            ],
            'answer' => 'Hasta hesabınızı Profil sayfasındaki hesap silme bölümünden kendiniz silebilirsiniz. Yaklaşan bir randevunuz varsa önce onu iptal etmeniz gerekebilir. Doktor ve personel hesaplarını yönetici kapatır.',
        ],
        29 => [
            'keywords' => [
                0 => 'e-postamı değiştir',
                1 => 'emailimi güncelle',
                2 => 'mailimi değiştir',
                3 => 'e-posta güncelleme',
            ],
            'answer' => 'E-posta adresinizi güncellemek için sağ üstteki profil menüsünden "Profil" seçeneğine gidip bilgilerinizi değiştirip kaydedebilirsiniz.',
        ],
        30 => [
            'keywords' => [
                0 => 'verilerim güvende mi',
                1 => 'veri güvenliği',
                2 => 'kvkk',
                3 => 'gizlilik politikası',
            ],
            'answer' => 'Verileriniz KVKK kapsamında korunur ve yalnızca sizi tedavi eden yetkili kişiler tarafından görüntülenebilir. Detaylı bilgi için ana sayfanın alt kısmındaki Gizlilik Politikası sayfasını inceleyebilirsiniz.',
        ],
        31 => [
            'keywords' => [
                0 => 'acil',
                1 => 'ambulans',
                2 => 'kalp krizi',
                3 => 'nefes alamıyorum',
                4 => 'bilinç kaybı',
                5 => 'zehirlenme',
                6 => 'çok kanama',
            ],
            'answer' => 'Bu bir acil durum gibi görünüyor. Lütfen hemen 112\'yi arayın veya en yakın acil servise gidin. Bu asistan acil durumlar için kullanılamaz, sadece uygulama ile ilgili sorularınıza yardımcı olabilir.',
        ],
        32 => [
            'keywords' => [
                0 => 'korkuyorum',
                1 => 'endişeliyim',
                2 => 'çok stresliyim',
                3 => 'gerginim',
                4 => 'kaygılıyım',
            ],
            'answer' => 'Bunu hissetmeniz çok normal, sağlıkla ilgili endişeler herkeste olur. Doktorunuzla açıkça konuşmanız, sorularınızı sormanız endişenizi azaltabilir. Randevunuzdan önce merak ettiklerinizi not almanızı öneririm.',
        ],
        33 => [
            'keywords' => [
                0 => 'yardımcı olamadın',
                1 => 'bu berbat',
                2 => 'işe yaramıyorsun',
                3 => 'anlamıyorsun beni',
                4 => 'saçmalıyorsun',
            ],
            'answer' => 'Üzgünüm, aradığınız cevabı veremedim. Sorunuzu farklı kelimelerle tekrar yazabilir misiniz? Yine de yardımcı olamazsam, HealthDesk destek ekibiyle doğrudan iletişime geçmenizi öneririm.',
        ],
        34 => [
            'keywords' => [
                0 => 'harikasın',
                1 => 'çok yardımcı oldun',
                2 => 'süpersin',
                3 => 'mükemmelsin',
            ],
            'answer' => 'Çok teşekkür ederim, bu beni mutlu etti! Başka bir konuda yardımcı olabileceğim bir şey varsa çekinmeden sorun.',
        ],
        35 => [
            'keywords' => [
                0 => 'ücretli mi',
                1 => 'ücret ne kadar',
                2 => 'para ödüyor muyum',
                3 => 'kullanmak ücretsiz mi',
            ],
            'answer' => 'HealthDesk platformunu kullanmak (randevu alma, kayıtlarınızı görüntüleme) ücretsizdir. Muayene ve tedavi ücretleri doktorunuz tarafından belirlenir ve randevu sonrası fatura olarak görürsünüz.',
        ],
        36 => [
            'keywords' => [
                0 => 'insanla konuşmak istiyorum',
                1 => 'gerçek biriyle görüş',
                2 => 'müşteri hizmetleri',
                3 => 'destek ekibi',
            ],
            'answer' => 'Şu an için gerçek bir destek temsilcisine bu sohbet üzerinden bağlanamıyorum, ancak sorunuzu buraya yazarsanız elimden geldiğince yardımcı olmaya çalışırım.',
        ],
        37 => [
            'keywords' => [
                0 => 'aynı gün iki randevu',
                1 => 'birden fazla randevu alabilir miyim',
                2 => 'ayni gun birden fazla',
            ],
            'answer' => 'Evet, farklı doktorlarla aynı gün birden fazla randevu alabilirsiniz. Ancak aynı doktordan aynı saat diliminde ikinci bir randevu alamazsınız.',
        ],
        38 => [
            'keywords' => [
                0 => 'kimliğimi unuttum',
                1 => 'belge getirmedim',
                2 => 'kimlik getirmem gerekiyor mu',
            ],
            'answer' => 'Randevunuza giderken kimliğinizi yanınızda bulundurmanız önerilir, ancak sistemde T.C. kimlik numaranız zaten kayıtlı olduğu için kimlik olmadan da muayene olabilirsiniz; bu konuda son karar kliniğe aittir.',
        ],
        39 => [
            'keywords' => [
                0 => 'randevumu değiştir',
                1 => 'tarihi değiştir',
                2 => 'randevu erteleme',
                3 => 'baska saate al',
            ],
            'answer' => 'Şu an doğrudan bir \'erteleme\' özelliği yok, ama mevcut randevunuzu iptal edip yeni bir tarih/saat için tekrar randevu alabilirsiniz. İptal ve yeniden alma birkaç saniye sürer.',
        ],
        40 => [
            'keywords' => [
                0 => 'reçetemi indir',
                1 => 'pdf indir',
                2 => 'belgeyi indir',
                3 => 'faturami indir',
            ],
            'answer' => 'Reçete, fatura ve tahlil sonuçlarınızı PDF olarak indirebilirsiniz. \'Tıbbi Geçmişim\' sekmesinden ilgili kaydı bulup indir simgesine tıklamanız yeterli.',
        ],
        41 => [
            'keywords' => [
                0 => 'ailem için randevu',
                1 => 'çocuğuma randevu',
                2 => 'annem için randevu al',
                3 => 'başkası adına randevu',
            ],
            'answer' => 'Şu anda her hesap tek bir kişiye ait olduğu için aile üyeleriniz adına aynı hesaptan randevu alamazsınız. Aile üyeniz için ayrı bir hesap oluşturmanız gerekir.',
        ],
        42 => [
            'keywords' => [
                0 => 'doktor gelmedi',
                1 => 'doktor randevuya çıkmadı',
                2 => 'doktor iptal etti ne olur',
            ],
            'answer' => 'Doktorunuz randevuyu iptal ederse randevunuz otomatik olarak \'İptal Edildi\' durumuna geçer ve size bildirim gönderilir. Yeni bir randevu almak için doktorlar listesine dönebilirsiniz.',
        ],
        43 => [
            'keywords' => [
                0 => 'bana şaka yap',
                1 => 'fıkra anlat',
                2 => 'komik bir şey söyle',
            ],
            'answer' => 'Doktorlar neden asla kart oyunu oynamaz? Çünkü hastalarını hep kontrol etmek zorundalar! 😄 Şimdi ciddi bir soru sorayım mı, size nasıl yardımcı olabilirim?',
        ],
        44 => [
            'keywords' => [
                0 => 'hava nasıl',
                1 => 'bugün hava',
                2 => 'yağmur yağacak mı',
            ],
            'answer' => 'Hava durumu konusunda maalesef bilgim yok, ben sağlık randevularınızla ilgileniyorum! Ama randevunuza giderken şemsiye almanızı öneririm, tedbir güzeldir.',
        ],
        45 => [
            'keywords' => [
                0 => 'randevu hatırlatması',
                1 => 'bana hatırlat',
                2 => 'unutmayayım diye',
            ],
            'answer' => 'Randevunuz oluşturulduğunda ve durumu değiştiğinde kayıtlı e-posta adresinize otomatik bildirim gönderilir. Ayrıca Panelim sayfasından tüm randevularınızı her an görebilirsiniz.',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => 'sgk nedir',
                2 => 'sgk kapsamı',
                3 => 'sigorta',
                4 => 'sgk ne kadar karşılıyor',
                5 => 'devlet karşılıyor mu',
            ],
            'answer' => 'SGK kapsamındaysanız, doktorunuz fatura kestiğinde SGK\'nın karşıladığı kısım otomatik hesaplanır. Ödeme ekranında toplam tutarı, SGK karşılamasını ve sizin ödeyeceğiniz tutarı ayrı ayrı görürsünüz.
SGK durumunuz "Sağlık Profilim" sayfasında "SGK Kapsamında" ya da "SGK Kapsamında Değil" rozetiyle gösterilir. Bu bilgiyi yalnızca yönetici güncelleyebilir, değiştirmek için kliniğe başvurmanız gerekir.
SGK kapsamında değilseniz tutarın tamamı size yansıtılır.',
        ],
    ],
];
