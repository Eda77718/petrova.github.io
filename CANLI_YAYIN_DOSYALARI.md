# Canlı Yayın — Sunucuya Yüklenmemesi Gereken Dosyalar

Bu liste **silmeden önce** kontrol içindir. Görsel derleme işleri bittikten sonra Node dosyaları kaldırılabilir.

## Node / derleme

| Dosya / klasör | Açıklama |
|----------------|----------|
| `package.json` | Görsel optimizasyon scriptleri |
| `package-lock.json` | npm kilit dosyası |
| `node_modules/` | sharp ve bağımlılıklar |
| `scripts/build-breed-webp.mjs` | Irk kartı WebP üretici |
| `scripts/optimize-images.mjs` | Toplu sıkıştırma |
| `scripts/buyuk-gorsel-webp.mjs` | 1 MB+ görseller için WebP |

## Duman / bakım scriptleri (CLI)

| Dosya | Açıklama |
|-------|----------|
| `scripts/smoke-engagement.php` | Mesaj, başvuru, şikayet testi |
| `scripts/smoke-vet-reviews.php` | Veteriner yorum testi |
| `scripts/smoke-mailer-validation.php` | SMTP adres doğrulama |
| `scripts/smoke-settings-secrets.php` | Ayar gizli anahtar testi |
| `scripts/canli-yayin-test-raporu.php` | Canlı yayın raporu üretici |
| `scripts/report-missing-images.php` | Eksik görsel tarayıcı |
| `scripts/report-duplicate-images.php` | Yinelenen görsel tarayıcı |
| `app/migrate_latest.php` | Veritabanı migrasyon (sunucuda bir kez CLI) |
| `app/migrate_json_to_mysql.php` | Eski JSON içe aktarma |
| `app/migrate.php` | Tarayıcıdan tam SQL (riskli) |
| `app/clean_legacy_password_fields.php` | Eski şifre alanı temizliği |
| `app/fetch_all_vets.php` | Vet toplu çekme |
| `app/sync_breeds_to_db.php` | Irk senkron |

## Çalışma zamanı / gizli

| Dosya / klasör | Açıklama |
|----------------|----------|
| `storage/logs/` | Hata ve giriş logları |
| `storage/reports/` | Rapor çıktıları |
| `app/data/login_attempts.json` | Giriş denemesi sayacı |
| `.env` | Ortam değişkenleri (varsa) |

## Dokümantasyon (isteğe bağlı)

| Dosya | Açıklama |
|-------|----------|
| `DEPLOYMENT_CLEANUP.md` | İngilizce özet |
| `CANLI_YAYIN_DOSYALARI.md` | Bu dosya |

## Canlıda kalması gerekenler

- `admin/.htaccess` — kurulum kilidi sonrası `setup.php` → login yönlendirmesi
- `storage/.setup_locked` — en az bir yönetici oluşunca oluşur
- `assets/img/listings/.htaccess` ve `assets/img/breeds/.htaccess`
- Kök, `app/`, `scripts/`, `storage/` `.htaccess` korumaları

## Yayın öncesi komutlar (bakım makinesinde)

```bash
php app/migrate_latest.php
php scripts/report-missing-images.php
php scripts/canli-yayin-test-raporu.php
npm install
npm run build:breed-webp
npm run build:buyuk-webp
```
