# Sürüm notları

`version.php` ile aynı numarayı kullan.

## 1.2.1 — 2026-12-08

- Açılır üst menü tüm sayfalarda; geri butonu kaldırıldı
## 1.2.0 — 2026-12-08

- Giriş sonrası üst menü tıklanınca sola genişler
- Admin: kullanıcı listesi, aktif/pasif/engelle, sil
## 1.1.14 — 2026-12-07

- Kilometre ve faz seçimi yüksekliği ikon satırıyla eşitlendi

## 1.1.13 — 2026-12-07

- Araç seçici yüksekliği düzenle/ekle ikonlarıyla eşitlendi

## 1.1.12 — 2026-12-07

- Logo/başlık tüm sayfalarda ana sayfaya gider ve yeniler

## 1.1.11 — 2026-12-07

- Araç düzenle / ekle butonları ikon

## 1.1.10 — 2026-12-07

- Çoklu kullanıcı izolasyonu: şarj budaması kullanıcıya özel
- Hesap değişiminde araç seçimi / sekme oturumu karışması giderildi
- Geçmiş km özeti yalnızca tek araç seçiliyken hesaplanır

## 1.1.9 — 2026-12-07

- Giriş / Çıkış üst barda metin yerine ikon

## 1.1.8 — 2026-12-07

- Alan bazlı renkler: km (mavi), ₺ (amber), mevcut/hedef/süre/amper ayrı neon tonları
- Geçmiş özeti ve hesap sonuç çipleri aynı semantik palete bağlandı

## 1.1.7 — 2026-12-07

- Neon tema canlandırması (cyan / elektrik mavi / magenta glow)
- Ortak `css/theme.css`

## 1.1.6 — 2026-12-07

- Km alanında aracın son km’si placeholder
- Geçmiş özetinde mesafe + ₺/100km + kWh/100km satırı

## 1.1.5 — 2026-12-07

- Geçmiş özeti: son dolum tüketim hesabına dahil edilmez (henüz harcanmamış)
- kWh/100km = önceki şarj enerjileri / (son km − ilk km)

## 1.1.4 — 2026-12-06

- `t` isim çakışması düzeltildi (çeviri yardımcısı `tr`)

## 1.1.3 — 2026-12-06

- Bozuk/eski oturumda boş ekran düzeltildi → otomatik misafir modu
- Giriş/Çıkış metin butonları her zaman görünür

## 1.1.2 — 2026-12-06

- Üst ikonlar SVG yerine metin glifi (daha güvenilir render)
- HTML/JS önbellek kırımı (`?v=` + Cache-Control)

## 1.1.1 — 2026-12-06

- Üst bar taşması düzeltildi (ikonlar + dil seçici)
- Dil seçici tek tuş (TR ↔ EN)

## 1.1.0 — 2026-12-06

- İngilizce dil desteği (TR / EN)
- Üst bardan dil seçici

## 1.0.0 — 2026-12-06

İlk canlı sürüm ([sarj.haksoft.tr](https://sarj.haksoft.tr)).

- Ev şarj hesabı (SoC, amper, süre, kWh, tutar)
- Çoklu araç ve şarj geçmişi
- Gmail / e-posta-cep girişi
- Misafir kullanım (kayıt tutulmaz)
- Mesken gece tarifesi (online + yedek)
- İletişim formu; ilk kullanıcı admin geri bildirimleri görür
- Ana sayfada okunmamış bildirim sayısı
- Bot koruması, HTTPS yönlendirme
- Footer’da sürüm bilgisi

