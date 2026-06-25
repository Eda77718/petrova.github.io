# Deployment Cleanup

Do not deploy these development/runtime artifacts:

- `node_modules/`
- `package.json` and `package-lock.json` after image build jobs are finished on the release artifact
- `storage/logs/`
- `storage/reports/`
- `app/data/login_attempts.json`
- `scripts/smoke-*.php`
- Build/maintenance scripts that are not needed on the web host:
  - `scripts/build-breed-webp.mjs`
  - `scripts/optimize-images.mjs`
  - `scripts/report-duplicate-images.php`
- `.env`, `*.log`, `*.tmp`, `*.bak`, `*.old`
- Local test fixtures or cache folders that are not referenced by production PHP

Before release:

1. Run `php app/clean_legacy_password_fields.php`.
2. Run `php app/migrate_json_to_mysql.php` on the target database if legacy JSON data must be imported.
3. Run `php scripts/report-missing-images.php` and review `storage/reports/missing-images.txt`.
4. Run `npm install` only on build or maintenance machines, then `npm run optimize:images` when image assets change.
5. Keep `assets/img/listings/.htaccess` and `assets/img/breeds/.htaccess` on Apache deployments.
6. Keep the root, `app/`, `scripts/`, `app/data/`, and `storage/` `.htaccess` protections on Apache deployments.

Thumbnail note:

- Listing and breed cards now lazy-load images in fixed aspect-ratio containers.
- For high traffic deployments, generate card thumbnails during upload or in a build job and store the thumbnail path with each listing image.
