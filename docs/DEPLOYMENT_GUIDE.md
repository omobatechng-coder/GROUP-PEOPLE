# TEAMHUB — Production Deployment Guide

## 1. Hosting Requirements
- **Web Server**: Apache (with `mod_rewrite`) or Nginx pointing document root strictly to `/public`.
- **PHP**: PHP 8.2 or 8.3 (FPM) with extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd`, `curl`, `xml`, `zip`, `fileinfo`, `bcmath`.
- **Database**: MySQL 8.0+ (recommended hosted in AWS Lagos / Azure West Africa / Nigerian NDPC-compliant data centre).
- **No Node.js Runtime Needed**: All CSS, JS, Chart.js, and Lucide icon bundles are pre-packaged in `public/`.

## 2. Step-by-Step Deployment
1. Upload application files outside public HTML and point your domain's web root to `<app_root>/public`.
2. Copy `.env.mysql.example` to `.env` and configure:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://teamhub.yourdomain.com`
   - `TEAMHUB_DEMO_MODE=false`
   - `DB_CONNECTION=mysql` and your production MySQL credentials.
3. Install production PHP dependencies & optimize caches:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate --force
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. **Remove Demo Data & Shared Demo Credentials (Mandatory Before Live Staff Entry)**:
   If you seeded demonstration records during staging review, wipe all demo staff, transactional fixtures, and shared-password demo accounts (`TeamHub@2026`), and provision a single unique production Group Super Administrator:
   ```bash
   php artisan teamhub:purge-demo \
     --keep-companies \
     --admin-email="admin@yourdomain.com" \
     --admin-name="Group Managing Director" \
     --admin-password="REPLACE_WITH_UNIQUE_16_CHAR_PASSWORD" \
     --force
   ```
   Then verify `TEAMHUB_DEMO_MODE=false` in `.env`, enable TOTP MFA on the new Super Admin account, and review the **Record-Category Retention Schedule** (Settings → NDPA Privacy & Breaches) with your Data Protection Officer.

5. Ensure private storage permissions (never publicly exposed):
   ```bash
   chmod -R 750 storage bootstrap/cache
   ```

## 3. Cron Scheduler & Queue Worker
Add a single cron entry on your PHP server so daily birthday drafts (`06:30 WAT`) and encrypted database backups (`02:00 WAT`) execute automatically:
```cron
* * * * * cd /path/to/teamhub && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Production Integrations (Never Simulated)
- **Meta WhatsApp Cloud API**:
  1. Register a verified Meta Business Portfolio and WhatsApp Business Account (WABA).
  2. Enter `WABA ID`, `Phone Number ID`, permanent `System User Access Token`, and `Webhook Verify Token` in **Settings → Meta WhatsApp API** (encrypted at rest in database or via `.env`).
  3. Point Meta's webhook callback URL to `https://teamhub.yourdomain.com/webhooks/whatsapp` so employee `STOP` opt-outs are automatically processed.
  4. Click **Test Live Meta Connection** to verify live connectivity.
- **Transactional Email (SPF / DKIM / DMARC)**:
  1. Configure SendGrid, Mailgun, Postmark, or corporate SMTP in **Settings → Transactional Email**.
  2. Publish SPF, DKIM, and DMARC DNS records on each sending domain to guarantee inbox delivery across Nigerian corporate filters.
  3. Click **Run Live SMTP Check** to verify live server handshake.
