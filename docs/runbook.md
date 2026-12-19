# Runbook

## Required processes

| Process | Command | Without it |
| --- | --- | --- |
| Web | PHP-FPM or equivalent | - |
| Worker | `php artisan queue:work --tries=3` | no email, no scans |
| Scheduler | `php artisan schedule:run` every minute | no automatic closing, cleanup, rescans or health check |
| ClamAV | `clamav` service | attachments cannot be downloaded |

Locally: `vendor/bin/sail artisan queue:work` and `vendor/bin/sail artisan schedule:work`.

## First installation

1. Configure the environment: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, https `APP_URL`, database, email, `SCANNER_DRIVER=clamav`, `CLAMAV_HOST`.
2. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
3. `php artisan migrate --force`, `php artisan optimize`, `php artisan filament:optimize`.
4. `php artisan support:create-workspace "Name" slug admin@domain` (asks for name and password).
5. Sign in to `/admin` and set up the second factor. Keep the recovery codes.

Never run the demo seed in production.

## Release and rollback

`php artisan down`, new code, `php artisan migrate --force`, `php artisan optimize`, `php artisan queue:restart`, `php artisan up`. Migrations so far only add tables and columns: to go back, restore the previous code, without `migrate:rollback`.

## Backup and restore

Save, encrypted and off the server: the database, `storage/app/private` (attachments) and `APP_KEY` (kept separately: without it second factors cannot be read).

```bash
mysqldump --single-transaction --routines --triggers --no-tablespaces "$DB_DATABASE" > backup.sql
tar -czf attachments.tar.gz -C storage/app private
```

Restore, always into a new database first:

```bash
mysql -e "CREATE DATABASE restore_check"
mysql restore_check < backup.sql
tar -xzf attachments.tar.gz -C storage/app
```

Compare the number of tables, row counts and `CHECKSUM TABLE`, then point `DB_DATABASE` to the restored database.

Verified on 2026-12-18 locally, database only (30 tables, identical counts and checksums). Attachments tried on 2026-12-19: archive extracted into an empty folder, identical files, consistent with the database rows. Encrypted backup and restore on the target environment not tried.

## Monitoring

- `GET /up`: the application answers.
- `php artisan support:health` (every 5 minutes): failed or stuck jobs, failed emails, attachments unscanned for more than 15 minutes. It exits with an error and logs `critical`: connect the log to an alert.
- To be covered by the infrastructure: latency, 5xx errors, disk space.

## Credentials and access

| Situation | Action |
| --- | --- |
| A SaaS token is compromised | Product, installation, Revoke credential; issue a new one and update `SUPPORT_API_TOKEN` |
| Routine rotation | Issue the new one, update the SaaS, revoke the old one |
| Operator without their phone | Verify their identity, then `php artisan support:reset-mfa email` |
| Operator leaving | Operators, Remove; reassign their tickets |

## Common errors

| Symptom | Likely cause |
| --- | --- |
| Attachments "not available" | ClamAV stopped or starting, worker stopped |
| No email | worker stopped, `MAIL_MAILER=log` |
| API `409 customers.identity_not_synced` | the SaaS did not call `PUT /identity` |
| API `403` | credential scope, disabled customer |

## Browser test results (2026-12-18, local)

Headless Chrome, back office and two demo SaaS (without tenants and multi-tenant), worker and ClamAV running.

| Test | Result |
| --- | --- |
| Issuing a credential from the back office | passed |
| Opening with attachment from the widget, operator reply, badge, download, email | passed |
| Internal note and internal attachment invisible to the customer | passed |
| Other user, other tenant, other product: list and download denied | passed |
| Tenant switch with the widget open | passed |
| Keyboard: focus in the panel, Esc, focus return | passed |
| 390px screen: widget, inbox, audit | passed, tables scroll horizontally |
| EICAR file: removed and recorded in the audit log | passed |
| Second factor: enrolment, sign-in with code, reset | passed (optional locally; the requirement is covered only by tests) |
| Hub unreachable: page usable, draft kept | passed |

Not tried: other browsers, screen reader, reopening and closing from the browser.

## Go-live checklist

- [ ] HTTPS, `APP_DEBUG=false`, secrets outside the repository
- [ ] Second factor set up by every operator
- [ ] ClamAV running, `support:health` connected to an alert
- [ ] Backup scheduled and restore tried on the target environment, attachments included
- [ ] Email with a verified domain
- [ ] Retention periods and privacy notice agreed with the privacy officer
- [ ] Full browser test: widget, operator reply, customer read, tenant isolation
