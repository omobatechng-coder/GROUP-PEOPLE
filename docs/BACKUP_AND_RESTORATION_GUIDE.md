# TEAMHUB — Database Backup & Restoration Guide

## 1. Automated & On-Demand Backups
- **Schedule**: Configured in `routes/console.php` to run `php artisan teamhub:backup` daily at **02:00 WAT (Africa/Lagos)**.
- **On-Demand**: Authorised administrators (`backups.manage`) can click **Run Backup Now** under **Settings → Database Backups**.
- **Storage Security**: Backups are compressed (`.gz`) and saved exclusively to private non-web-accessible storage at `storage/app/private/backups/`. Download requires authentication and `backups.manage` permission and is recorded in `audit_logs`.

## 2. Restoring a MySQL Production Backup
1. Place the portal into maintenance mode:
   ```bash
   php artisan down --secret="maintenance-bypass-token"
   ```
2. Extract and restore the compressed SQL dump:
   ```bash
   gunzip -c storage/app/private/backups/teamhub_mysql_YYYY-MM-DD_HHMMSS.sql.gz \
     | mysql -h 127.0.0.1 -u teamhub_user -p teamhub_production
   ```
3. Clear caches and verify migrations:
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   php artisan up
   ```

## 3. Restoring a SQLite Backup (Preview / Staging)
```bash
php artisan down
gunzip -c storage/app/private/backups/teamhub_sqlite_YYYY-MM-DD_HHMMSS.sqlite.gz > database/database.sqlite
php artisan optimize:clear
php artisan up
```

## 4. Recommended Off-Site Disaster Recovery
- Sync `storage/app/private/backups/` and `storage/app/private/documents/` nightly using server-side encryption (AES-256) to an NDPC-compliant African/Nigerian cloud bucket (e.g., AWS `af-south-1` / Lagos edge or Azure West Africa).
- Test restoration quarterly into a staging environment to verify integrity.
