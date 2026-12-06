# Şarj Hesap

Ev tipi elektrikli araç şarjı için kWh ve tutar hesabı. Birden fazla araç, şarj geçmişi, Gmail veya e-posta/cep ile giriş.

Canlı: [sarj.haksoft.tr](https://sarj.haksoft.tr)  
Haksoft · [MIT](LICENSE) · sürüm: `version.php` / [CHANGELOG](CHANGELOG.md)

## Ne işe yarar?

- Batarya (kWh), monofaze / trifaze, SoC aralığı
- Amper veya süreye göre enerji ve tahmini ücret
- Araç bazlı geçmiş (km opsiyonel)
- Mesken üç zamanlı gece tarifesi (çekilemezse son kayıtlı fiyat)
- Footer’dan iletişim formu
- Girişsiz kullanım (hesap tutulmaz; kayıt için giriş gerekir)

## Kurulum

Gereksinim: PHP 8.1+, `pdo_sqlite`, `curl`, `openssl`, Apache `mod_rewrite`.

```bash
git clone https://github.com/KULLANICI/sarj-hesap.git
cd sarj-hesap
cp config.secrets.example.php config.secrets.php
```

`config.secrets.php` içine kendi `jwt_secret` ve (istersen) Google OAuth bilgilerini yaz. Alternatif: `JWT_SECRET`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` ortam değişkenleri.

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

WAMP örneği: dosyaları `www/eSarj` altına koy → `http://localhost/eSarj/`  
Canlıda kök dizine koy → `https://sarj.haksoft.tr/`

Veritabanı ilk istekte `data/esarj.sqlite` olarak oluşur. Bu klasör ve sqlite dosyası web’den kapalıdır; git’e de girmez.

## Gmail girişi

Google Cloud Console’da OAuth Web client oluştur. Redirect URI örnekleri:

```text
http://localhost/eSarj/api/auth/google/callback
https://sarj.haksoft.tr/api/auth/google/callback
```

Client ID / Secret’ı `config.secrets.php` veya env’e koy.

İstersen URL’leri sabitle (lokal ve prod ayrı; istek host’una göre seçilir):

```php
'app_url' => 'https://sarj.haksoft.tr',
'app_url_local' => 'http://localhost/eSarj',
'allowed_hosts' => ['sarj.haksoft.tr', 'localhost', '127.0.0.1'],
```

İkisini de boş bırakırsan adres her istekte otomatik üretilir; sorun olmaz.

## Güvenlik

Ayrıntı: [SECURITY.md](SECURITY.md)

Kısaca: sırları ve sqlite’ı commit etme; `data/` ve `lib/` Apache ile engelli; giriş / kayıt / iletişim formlarında bot koruması var.

## API

Önek: `/api` (local alt dizinde `/eSarj/api`)

| | |
|--|--|
| `GET /health` | kontrol |
| `GET /bot/challenge?action=` | form token (`login`, `register`, `contact`) |
| `POST /auth/login` · `/auth/register` | bot korumalı |
| `GET /auth/google` | Gmail |
| `POST /contact` | iletişim |
| `GET /tariff` | gece tarifesi |
| `/vehicles` · `/charges` | JWT gerekir |

## Sürüm

Her yayın/yüklemede:

1. `version.php` içinde `version` ve `released` güncelle (örn. `1.0.1`)
2. `CHANGELOG.md` üstüne kısa not ekle
3. Footer ve `GET /api/health` bu değeri gösterir

## Not

Hesaplar tahmindir; faturanızdaki resmi tarifenin yerini tutmaz.

Katkı için: [CONTRIBUTING.md](CONTRIBUTING.md)
