# HealthDesk mobil uygulaması

HealthDesk hastanesinin hasta uygulaması (iOS ve Android). Web ile aynı REST API'yi kullanır; doktor, personel ve yönetici hesapları yalnızca webde çalışır. Portföy projesidir.

| Açılış | Panel | Randevu alma | Randevular | Takiplerim |
|---|---|---|---|---|
| ![Açılış](docs/screenshots/01-acilis.jpg) | ![Panel](docs/screenshots/02-panel.jpg) | ![Randevu alma](docs/screenshots/03-randevu-al.jpg) | ![Randevular](docs/screenshots/04-randevular.jpg) | ![Takiplerim](docs/screenshots/05-takiplerim.jpg) |

Görüntülerdeki kişiler ve veriler kurgusaldır. Doktor fotoğrafları yapay zekâ ile üretilmiştir.

## Neler yapıyor?

- Bölüm, doktor, gün ve saat seçerek randevu alma, iptal ve "Gelecek misiniz?" yanıtı
- Muayeneler, reçeteler, tahlil sonuçları, faturalar ve PDF belgeler
- Tansiyon, kan şekeri ve kilo takibi, grafikler ve tahlillerin değişimi
- İlaç saatleri ve günlük işaretleme listesi
- Şikâyete göre hızlı değerlendirme ve sağlık hesaplayıcıları
- Çocuk ekleme, onun adına randevu alma ve kayıtlarını görme
- Geçmişi hangi doktorun göreceğini seçme
- 10 dil, açık ve koyu tema

Ödeme bir simülasyondur, hiçbir şey tahsil edilmez. Hızlı değerlendirme tıbbi tavsiye değildir.

## Teknoloji

Flutter 3.44, Riverpod, go_router, dio. Oturum anahtarı telefonun güvenli deposunda saklanır.

## Çalıştırma

Önce [web uygulaması](../README.tr.md#kurulum) açık olmalıdır.

```bash
flutter pub get
flutter run --dart-define=API_URL=http://127.0.0.1:8000
```

Gerçek telefonda `127.0.0.1` yerine bilgisayarın yerel ağdaki adresi yazılır ve web `--host=0.0.0.0` ile açılır.

Demo hesap: `ahmet.yildirim@healthdesk.test`, parola `demo1234`.

## Testler

```bash
flutter analyze
flutter test    # 216 test
```

Testler, ekranların dar telefonda ve büyütülmüş yazıyla Türkçe, Almanca, Fransızca ve Rusçada taşmadığını da denetler.

## Lisans

Tüm hakları saklıdır. Ayrıntı: [LICENSE](../LICENSE).
