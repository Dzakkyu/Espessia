# Deployment, backup, and rollback

## Environment

Set these production values:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://domain-production.example`
- `APP_KEY` from Laravel's encrypted secret store
- `DB_CONNECTION` and database credentials
- `MAIL_*` provider credentials
- `CACHE_STORE` to Redis or database
- `QUEUE_CONNECTION` to Redis or database
- `SESSION_DRIVER=database` or Redis

## Required storage

- Create `storage/app/public` or configure a durable object storage disk.
- Ensure `storage/`, `bootstrap/cache/`, and database storage are writable by the web process.
- Persist uploaded image data if database storage remains in use.

## Release

1. Deploy source and install dependencies.
2. Run `php artisan optimize:clear`.
3. Run `php artisan migrate --force --no-interaction`.
4. Run `vendor/bin/pint --test --format agent` or Pint in CI.
5. Run `php artisan test --compact`.
6. Run `npm ci && npm run build`.
7. Run `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
8. Restart queue workers and PHP-FPM.
9. Configure the Midtrans webhook URL to `/api/payments/midtrans/webhook`.
10. Start queue workers with `php artisan queue:work --queue=notifications,default --tries=5 --timeout=90`.
9. Verify `/up`, login, checkout, admin dashboard, and `/api-docs`.
10. Verify `/health`, queue worker, WhatsApp provider, and Midtrans webhook.

## Database backup

- Create a full database backup before every migration.
- Export daily backups and retain at least 30 daily and 12 monthly copies.
- Store backups outside the application server and encrypt them.
- Test restoration in staging at least monthly.

Example SQLite backup:

```powershell
Copy-Item database/database.sqlite "backups/database-$(Get-Date -Format yyyyMMdd-HHmmss).sqlite"
```

For MySQL/PostgreSQL, use the provider snapshot or native dump tool.

## Rollback

1. Stop accepting new writes or enable maintenance mode.
2. Restore the application release containing the previous code.
3. Restore the pre-release database backup when a migration is irreversible.
4. Re-run `php artisan config:clear && php artisan route:clear && php artisan view:clear`.
5. Restart queue workers and verify `/up` plus primary user flows.

Do not run `migrate:rollback` as the only rollback mechanism in production unless the migration is known to be reversible and the data loss is understood.
