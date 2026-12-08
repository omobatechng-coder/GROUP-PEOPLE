# TEAMHUB — Production Deployment Guide

## 1. Hosting Requirements
- **Web Server**: Apache (with `mod_rewrite`) or Nginx pointing document root strictly to `/public`.
- **PHP**: PHP 8.2 or 8.3 (FPM) with extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd`, `curl`, `xml`, `zip`, `fileinfo`, `bcmath`.
- **Database**: MySQL 8.0+ (recommended hosted in an NDPC-compliant region such as AWS Lagos / Azure West Africa) or persistent SQLite.
- **No Node.js Runtime Needed**: All CSS, JS, and Lucide icon bundles are static and pre-packaged in `public/`.

## 2. Step-by-Step Deployment
1. Upload application files outside public HTML and point your domain's web root to `<app_root>/public`.
2. Copy `.env.mysql.example` to `.env` and configure:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://teamhub.yourdomain.com`
   - `TEAMHUB_SETUP_SECRET=<strong-random-one-time-key>`
   - `DB_CONNECTION=mysql` and your production MySQL credentials.
3. Install production PHP dependencies, run migrations, and seed baseline configuration (3 companies, 9 roles, 6 retention policies — zero demo staff or users):
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate --force
   php artisan migrate --force
   php artisan db:seed --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. **First-Time Owner Setup (One Login Only)**:
   - Open `https://teamhub.yourdomain.com/setup`.
   - Enter your `TEAMHUB_SETUP_SECRET`, full name, email address, and a strong password (10+ characters).
   - Once created, `/setup` is **permanently locked** and public registration remains disabled.
   - Immediately enable **TOTP Multi-Factor Authentication** under **Settings → MFA & Security**.
5. **Cleaning Legacy Demonstration Records (If Upgrading an Earlier Staging DB)**:
   Run a dry run first to verify that zero genuine employee records are affected, then execute the safe backup-first cleanup:
   ```bash
   php artisan teamhub:purge-demo --dry-run
   php artisan teamhub:purge-demo --force
   ```
   This creates an encrypted database backup before removing only demonstration records while preserving the 3 genuine companies and all genuine staff.
6. Ensure private storage permissions (never publicly exposed):
   ```bash
   chmod -R 750 storage bootstrap/cache
   ```

## 3. Cron Scheduler
Add a single cron entry on your PHP server so daily birthday drafts (`06:30 WAT`) and database backups (`02:00 WAT`) execute automatically:
```cron
* * * * * cd /path/to/teamhub && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Live Messaging Integrations (Never Simulated)
Check live readiness at any time under **Settings → Integration Status**.

### Meta WhatsApp Cloud API
1. Register a verified Meta Business Portfolio and WhatsApp Business Account (WABA).
2. Enter `WABA ID`, `Phone Number ID`, permanent `System User Access Token`, and `Webhook Verify Token` in **Settings → WhatsApp API** (credentials are encrypted at rest and never displayed back in full).
3. Configure Meta's webhook callback URL to `https://teamhub.yourdomain.com/webhooks/whatsapp` (subscribed to `messages`) so delivery statuses (`sent`, `delivered`, `read`, `failed`) and employee `STOP` opt-outs update automatically.
4. Click **Test WhatsApp Connection**, then verify end-to-end delivery from an employee profile via **Send WhatsApp Test**.

### Independent SMS Provider (Termii / Custom HTTP)
1. Open **Settings → SMS Gateway**.
2. Select **Termii (Nigeria & Global)** or **Custom HTTP JSON Gateway**, enter your API key (encrypted at rest) and approved Sender ID, and save.
3. Optional: Configure your provider's DLR callback webhook to `https://teamhub.yourdomain.com/webhooks/sms`.
4. Click **Test SMS Connection**, then verify delivery from an employee profile via **Send SMS Test**.

### Transactional Email (SMTP — SPF / DKIM / DMARC)
1. Configure SendGrid, Mailgun, Postmark, or corporate SMTP in **Settings → Email (SMTP)**.
2. Publish SPF, DKIM, and DMARC DNS records on your sending domain.
3. Click **Test SMTP Connection** to verify a live TCP/SMTP handshake.
