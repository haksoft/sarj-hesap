# Güvenlik

## Commit edilmeyecekler

- `config.secrets.php`
- `.env`
- `data/` altındaki sqlite ve kullanıcı verisi

Örnek şablon: `config.secrets.example.php` (`jwt_secret` en az 32 karakter rastgele olmalı; `CHANGE_ME` çalışmaz).

## Sunucu

Apache’de `AllowOverride` açık olsun. Projede:

- kök `.htaccess` → `data/` ve `lib/` yasak
- `data/.htaccess`, `lib/.htaccess` → erişim yok
- `config.php` / `config.secrets.php` dosya engeli

Nginx’te aynı yolları kapatın. İsterseniz sqlite’ı document root dışına alıp `db_path` ile gösterin.

Canlıda HTTPS kullanın. Mümkünse `app_url` veya `allowed_hosts` tanımlayın.

## Herkese açık uçlar

Bunlar bilerek açık; bot koruması var:

- `GET /api/bot/challenge`
- `POST /api/auth/login`
- `POST /api/auth/register`
- `POST /api/contact`

## Bildirim

Açık issue yerine önce [haksoft.tr](https://haksoft.tr) veya uygulamadaki iletişim formu üzerinden yazın.
