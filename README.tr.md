# HealthDesk

[![Web testleri](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/web.yml/badge.svg)](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/web.yml) [![Mobil testleri](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/mobil.yml/badge.svg)](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/mobil.yml)

**Dil:** [English](README.md) | Türkçe

**Özel hastane randevu ve hasta yönetim sistemi.** Hastalar randevu alır ve sağlık kayıtlarını izler, doktorlar muayeneyi tek ekrandan yürütür, danışma ve yönetim hastanenin geri kalanını yönetir. Hastaların kullandığı Flutter mobil uygulaması aynı API'ye bağlanır. Portföy projesidir.

| Klasör | İçerik | Teknolojiler |
|---|---|---|
| [`web/`](web) | Web uygulaması, REST API ve veritabanı | Laravel 13, Blade, Tailwind CSS, Alpine.js |
| [`mobil/`](mobil) | Hasta uygulaması (iOS ve Android) | Flutter |

![Ana sayfa](web/docs/screenshots/01-ana-sayfa.jpg)

| Hasta paneli | Randevu alma |
|---|---|
| ![Hasta paneli](web/docs/screenshots/02-hasta-paneli.jpg) | ![Randevu alma](web/docs/screenshots/03-randevu-al.jpg) |
| **Doktor paneli** | **Sağlık takibi** |
| ![Doktor paneli](web/docs/screenshots/04-doktor-paneli.jpg) | ![Sağlık takibi](web/docs/screenshots/07-takiplerim.jpg) |
| **Yönetici paneli** | **Koyu tema** |
| ![Yönetici paneli](web/docs/screenshots/05-yonetici-paneli.jpg) | ![Koyu tema](web/docs/screenshots/06-koyu-tema.jpg) |

**Mobil uygulama (yalnızca hastalar)**

![Mobil uygulama (yalnızca hastalar)](web/docs/screenshots/mobil.jpg)

Tüm kişiler, hesaplar, klinik veriler ve fotoğraflar kurgusaldır. Doktor fotoğrafları yapay zekâ ile üretilmiştir, gerçek kişilere ait değildir.

## Özellikler

**Hastalar**
- Tek sayfada randevu: bölüm, doktor, gün ve saat; seçimler yanda özetlenir
- Hızlı değerlendirme (triyaj): 9 şikayet kategorisi, kategoriye özel sorular, sonucu doğrudan acil yapan "kırmızı bayrak" cevapları, aciliyet puanı ve "şimdi ne yapmalısınız" önerileri
- Sağlık profili, geçmiş ziyaretler, faturalar ve canlı kart önizlemeli ödeme ekranı
- Tıbbi geçmiş: reçeteler, tahlil sonuçları ve görüntüleme önizlemeleri (EKG, akciğer röntgeni, MR örnekleri)
- Sağlık takibi: evde ölçülen tansiyon, kan şekeri ve kilo için grafikler, tekrarlanan tahlillerin zaman içindeki değişimi
- Reçeteden gelen ilaç saatleri, günlük işaretleme listesi ve uygulama içi hatırlatma
- Randevudan bir gün önce "Gelecek misiniz?" sorusu; gelemeyecek hastanın saati bekleme listesine açılır
- Veliler çocuklarını ekler; onlar için kendi hesabından randevu alır, kayıtlarını ve bildirimlerini görür
- Veri izni: tüm geçmişi hangi doktorun göreceğini hasta seçer
- Dolu saatler için bekleme listesi ve kendi bakım geçmişinin özeti

**Doktorlar**
- Haftalık takvim ve bugünün ajandası
- Tek sayfalık muayene ekranı: geçmiş, not, reçete ve kontrol randevusu; muayene bitince birlikte kaydedilir
- Aramalı hasta listesi ve evde ölçtüğü son değer sınır dışında olan hastalar (yalnızca geçmişini paylaşanlar)
- Hazır not ve reçete şablonları, ilaç hastanın alerji notuyla eşleşirse uyarı
- İstatistikler: aylara göre muayene ve yeni hasta, en yoğun saat ve günler, gelmeyen oranı, sık yazılan tanılar
- Özet panelli hasta geçmişi, reçeteler, tahlil sonuçları (PDF rapor) ve faturalar
- Faturalar, SGK'nın karşıladığı kısım ve hastanın ödediği kısım olarak otomatik ayrılır

**Personel (danışma)**
- Hasta kaydeder, randevu alır ve iptal eder, klinikte alınan ödemeyi işler

**Yöneticiler**
- Hasta, doktor, personel, randevu ve ödeme yönetimi; doktor izinleri ve tatiller
- Çöp kutusu sayfasıyla yumuşak silme
- Gelir, SGK karşılaması, hızlı değerlendirme istatistikleri ve sistem özeti içeren panel
- Excel, CSV ve PDF raporlar, denetim kaydı ve sistem durumu sayfası (hatalar, yedek, zamanlanmış işler)

**Genel**
- 10 dil: Türkçe, İngilizce, Almanca, Fransızca, Rusça, Arapça, İspanyolca, İtalyanca, Çince, Japonca
- Sabit klinik saatleri (Pazartesi-Cuma, 08:00-18:00), `web/config/clinic.php` dosyasından ayarlanır
- E-postalar: randevu durumu, fatura kesildi, ödeme alındı, hoş geldin ve randevudan yaklaşık 24 saat önce hatırlatma
- Randevu, tahlil, reçete ve fatura sorularını kullanıcının kendi verisinden yanıtlayan, doktorların boş saatlerini bulan ve şikayete göre bölüm öneren yardım asistanı
- Telefon ve tablet için uyumlu arayüz, açık ve koyu tema

## Teknoloji

| Alan | Kullanılan |
|---|---|
| Arka uç | PHP 8.5, Laravel 13, Laravel Sanctum |
| Arayüz | Blade, Tailwind CSS, Alpine.js, Vite |
| Veritabanı | SQLite veya MySQL 8 (testler ikisinde de çalışır) |
| Mobil | Flutter, Riverpod, go_router |
| Kalite | PHPUnit, Larastan, Pint, Playwright, GitHub Actions |

## Nasıl çalışıyor?

```mermaid
flowchart LR
    M["Hasta<br>Flutter uygulaması"] -->|REST API| A["Laravel 13"]
    W["Hasta, doktor, personel, yönetici<br>web"] --> A
    A --> S["İş kuralları<br>web/app/Support"]
    S --> V[("SQLite / MySQL")]
    Z["Zamanlanmış işler<br>hatırlatma, yedek, bekleme listesi"] --> S
    S --> K["Kuyruk<br>e-postalar"]
```

## Çözülen başlıca sorunlar

| Sorun | Çözüm |
|---|---|
| İki kişi aynı saati aynı anda almak isterse | Saat bir işlem içinde kilitle denetlenir, veritabanındaki tekillik kuralı ikinci isteği reddeder. |
| Veritabanı dosyası ele geçerse | Sağlık metinleri şifreli saklanır, düz metin yalnızca uygulamanın içinde okunur. |
| Hasta geçmişini her doktorun görmesini istemezse | Tüm geçmişi hangi doktorun göreceğini hasta seçer. |
| Veli çocuğu adına işlem yaparsa | Yalnızca kendi reşit olmayan çocuğu için, kendi oturumuyla yapabilir. |
| Sayfaya zararlı kod sızdırılırsa | İçerik güvenlik politikası (CSP) yalnızca o yanıta özel anahtarı taşıyan betikleri çalıştırır. |
| Hasta randevuya gelemeyecekse | Bir gün önce sorulur; "hayır" derse saat bekleme listesine açılır. |

## Kurulum

En kolayı Docker'dır; PHP, MySQL ya da Node kurmak gerekmez:

```bash
cd web
docker compose up --build -d
```

Ardından http://localhost:8090 adresini açın. Ayrıntı: [docs/DOCKER.md](web/docs/DOCKER.md)

Docker olmadan PHP 8.4.1 veya üstü, Composer ve Node.js gerekir:

```bash
git clone https://github.com/ERENBAYSAL/healthdesk.git
cd healthdesk/web
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Ardından http://127.0.0.1:8000 adresini açın. Arayüz geliştirirken `npm run build` yerine `npm run dev` kullanın.

`php artisan migrate:fresh --seed` aşağıdaki demo verisini yükler. Veritabanındaki her şeyi siler, o yüzden yalnızca yeni bir kurulumda kullanın.

E-postalar `storage/logs/laravel.log` dosyasına yazılır (`MAIL_MAILER=log`). Hatırlatma e-postaları, ilaç hatırlatmaları ve randevu soruları zamanlanmış görevlerle gönderilir; yerelde denemek için ikinci bir terminalde `php artisan schedule:work` açık kalmalıdır.

## Demo hesaplar

Tüm hesapların parolası `demo1234`.

| Rol | E-posta | Not |
|---|---|---|
| Yönetici | `admin@healthdesk.test` | Genel bakış ve yönetim |
| Personel (danışma) | `derya.aslan@healthdesk.test` | Hasta kaydeder, randevu alır ve iptal eder, klinikte alınan ödemeyi işler |
| Doktor | `ayse.yilmaz@healthdesk.test` | Kardiyoloji, yaklaşan randevuları var |
| Hasta | `ahmet.yildirim@healthdesk.test` | SGK'lı; ödenmemiş faturası, görüntüleme sonuçları ve birkaç ziyareti var |
| Hasta | `selma.korkmaz@healthdesk.test` | SGK'sız; ödenmemiş faturası ve bekleme listesi kaydı var |

Diğer doktorlar aynı düzende (`mehmet.kaya`, `zeynep.demir`, `ali.sahin`, `elif.celik`, `can.aydin`, `burak.ozturk`, `selin.arslan`, `kerem.yildiz`, `deniz.koc`, `merve.polat`, `ece.yildirim`, `asli.erdem`, `hakan.aksoy`, `nazli.gunes`, `tolga.ucar`, `irem.sezer`, `levent.bas`, `onur.tekin`, `gizem.akin` ve ardından `@healthdesk.test`). Üç hasta daha var (`emre.aksoy`, `zeynep.kurt`, `can.bozkurt`).

## Kısa tur

1. **Ahmet** ile giriş yapıp "Geçmiş Ziyaretlerim" sayfasını açın: bir fatura ödenmemiş. Ödeme ekranında `4242 4242 4242 4242` kartını, ileri bir son kullanma tarihini ve herhangi bir CVV'yi kullanarak ödeyin. Hiçbir şey tahsil edilmez.
2. "Tıbbi Geçmişim" sayfasında reçeteleri, tahlil sonuçlarını ve görüntüleme önizlemelerini görün.
3. Hızlı değerlendirme yapın, örneğin kola yayılan göğüs ağrısı: diğer cevaplar ne olursa olsun sonuç acil çıkar.
4. Randevu alın. Yalnızca hafta içi 08:00-18:00 arası seçilebilir.
5. **Dr. Ayşe Yılmaz** ile giriş yapın: haftalık takvimi, ardından bir hastanın geçmişini ve özet panelini açın. Faturası olmayan tamamlanmış bir ziyaret için fatura kesin, SGK payı otomatik hesaplanır.
6. **Yönetici** ile giriş yapıp paneli, ödemeleri ve çöp kutusunu inceleyin.
7. Dili ve açık / koyu temayı sağ üstten değiştirin.

## Testler

```bash
cd web
php artisan test              # 700 test
vendor/bin/phpstan analyse    # statik analiz
vendor/bin/pint --test        # kod biçimi
npx playwright test           # gerçek tarayıcı testleri
```

GitHub Actions bunları, paketlerin güvenlik taramasını ve Docker kurulumunu her değişiklikte çalıştıracak şekilde ayarlıdır. Mobil uygulamanın ayrıca 216 testi vardır.

API belgesi: [docs/openapi.json](web/docs/openapi.json)

## Notlar ve bilinen sınırlamalar

- **Ödeme bir simülasyondur.** Kart numarası doğrulanır (16 hane, Luhn kontrolü, son kullanma tarihi) ama hiçbir ödeme sağlayıcısı yoktur, hiçbir şey tahsil edilmez ve yalnızca son dört hane saklanır.
- **Tıbbi tavsiye değildir.** Hızlı değerlendirme soruları, aciliyet kuralları ve gizlilik ile kullanım koşulu metinleri bir hekim ya da avukat tarafından gözden geçirilmemiştir.
- **"Yapay zeka" özellikleri kural tabanlıdır.** Özet panelleri veriden şablonlarla üretilir, yardım asistanı soruyu sunucuda kurallarla çözer (`web/app/Support/Assistant`). Hiçbir dil modeli kullanılmaz, sağlık verisi dışarı çıkmaz.
- **Çeviriler yapay zeka desteğiyle hazırlanmıştır** ve ana dili konuşan biri tarafından gözden geçirilmemiştir. Yardım asistanının boş saat, tarih ve şikayet anlama özelliği Türkçe ve İngilizcede en iyi çalışır. Arapça sağdan sola desteği kısmidir.
- E-postalar, onları tetikleyen oturumun dilinde gider; zamanlanmış hatırlatmalar varsayılan dildedir.
- SGK varsayılanları (%70 karşılama, 1.000 TL tavan) `Invoice` modelindeki sabitlerdir.

## Lisans

Tüm hakları saklıdır. Kod yalnızca incelenmek üzere paylaşılmıştır; izinsiz kullanılamaz, kopyalanamaz ve dağıtılamaz. Ayrıntı: [LICENSE](LICENSE).
