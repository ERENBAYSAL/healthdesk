# Docker ile çalıştırma (yerel geliştirme / demo)

Docker kurulu bir bilgisayarda PHP, MySQL veya Node kurmadan projeyi tek komutla açar.

| Kutu | Ne yapar | Adres |
|---|---|---|
| app | Laravel uygulaması | http://localhost:8090 |
| db | MySQL 8 (veri kalıcıdır) | 127.0.0.1:3308 |
| worker | Arka plan işleri (e-postalar) | |
| scheduler | Zamanlanmış işler (hatırlatma, yedek) | |
| mailpit | Gönderilen e-postaları yakalar, dışarı göndermez | http://localhost:8026 |

```bash
docker compose up --build -d      # başlat (ilk seferde birkaç dakika sürer)
docker compose logs -f app        # günlüğü izle
docker compose down               # durdur, veri kalır
docker compose down -v            # durdur ve TÜM veriyi sil
```

İlk açılışta demo verisi yüklenir; hesaplar README'deki tablodadır.

Testleri MySQL üzerinde çalıştırmak için:

```bash
docker compose exec -e DB_DATABASE=healthdesk_test app php artisan test
```

Sağlık kayıtları şifreli saklanır. Şifre anahtarı `app-storage` biriminde durur; `down -v` onu da siler.

Bu düzen canlı ortam için değildir.
