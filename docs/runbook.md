# Runbook

## Processi richiesti

| Processo | Comando | Senza |
| --- | --- | --- |
| Web | PHP-FPM o equivalente | - |
| Worker | `php artisan queue:work --tries=3` | niente email né scansioni |
| Scheduler | `php artisan schedule:run` ogni minuto | niente chiusure automatiche, pulizie, nuove scansioni, controllo di salute |
| ClamAV | servizio `clamav` | allegati non scaricabili |

In locale: `vendor/bin/sail artisan queue:work` e `vendor/bin/sail artisan schedule:work`.

## Prima installazione

1. Configurare l'ambiente: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL` https, database, email, `SCANNER_DRIVER=clamav`, `CLAMAV_HOST`.
2. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
3. `php artisan migrate --force`, `php artisan optimize`, `php artisan filament:optimize`.
4. `php artisan support:create-workspace "Nome" slug admin@dominio` (chiede nome e password).
5. Accedere a `/admin` e configurare il secondo fattore. Conservare i codici di recupero.

Non eseguire il seed demo in produzione.

## Rilascio e rollback

`php artisan down`, nuovo codice, `php artisan migrate --force`, `php artisan optimize`, `php artisan queue:restart`, `php artisan up`. Le migrazioni finora aggiungono solo tabelle e colonne: per tornare indietro si ripristina il codice precedente, senza `migrate:rollback`.

## Backup e restore

Da salvare, cifrati e fuori dal server: database, `storage/app/private` (allegati) e `APP_KEY` (conservata a parte: senza, i secondi fattori sono illeggibili).

```bash
mysqldump --single-transaction --routines --triggers --no-tablespaces "$DB_DATABASE" > backup.sql
tar -czf allegati.tar.gz -C storage/app private
```

Restore, sempre prima in un database nuovo:

```bash
mysql -e "CREATE DATABASE restore_check"
mysql restore_check < backup.sql
tar -xzf allegati.tar.gz -C storage/app
```

Confrontare numero di tabelle, conteggi e `CHECKSUM TABLE`, poi puntare `DB_DATABASE` al database ripristinato.

Verificato il 2026-12-18 in locale sul solo database (30 tabelle, conteggi e checksum identici). Allegati provati il 2026-12-19: archivio estratto in una cartella vuota, file identici e coerenti con le righe del database. Backup cifrato e restore nell'ambiente di destinazione non provati.

## Monitoraggio

- `GET /up`: l'applicazione risponde.
- `php artisan support:health` (ogni 5 minuti): job falliti o fermi, email fallite, allegati non scansionati da oltre 15 minuti. Esce con errore e scrive `critical` nel log: collegare il log a un avviso.
- Da coprire con l'infrastruttura: latenza, errori 5xx, spazio disco.

## Credenziali e accessi

| Situazione | Azione |
| --- | --- |
| Token di un SaaS compromesso | Prodotto, installazione, Revoca credenziale; emettere la nuova e aggiornare `SUPPORT_API_TOKEN` |
| Rotazione ordinaria | Emettere la nuova, aggiornare il SaaS, revocare la vecchia |
| Operatore senza il telefono | Verificarne l'identità, poi `php artisan support:reset-mfa email` |
| Operatore che lascia | Operatori, Rimuovi; riassegnare i suoi ticket |

## Errori comuni

| Sintomo | Causa probabile |
| --- | --- |
| Allegati "non disponibili" | ClamAV fermo o in avvio, worker fermo |
| Nessuna email | worker fermo, `MAIL_MAILER=log` |
| API `409 customers.identity_not_synced` | il SaaS non ha chiamato `PUT /identity` |
| API `403` | scope della credenziale, cliente disattivato |

## Esito della prova da browser (2026-12-18, locale)

Chrome headless, back office e due SaaS demo (senza tenant e multi-tenant), worker e ClamAV attivi.

| Prova | Esito |
| --- | --- |
| Emissione credenziale dal back office | superata |
| Apertura con allegato dal widget, risposta operatore, badge, download, email | superata |
| Nota interna e allegato interno invisibili al cliente | superata |
| Altro utente, altro tenant, altro prodotto: elenco e download negati | superata |
| Cambio tenant con widget aperto | superata |
| Tastiera: focus nel pannello, Esc, ritorno del focus | superata |
| Schermo 390px: widget, inbox, audit | superata, le tabelle scorrono in orizzontale |
| File EICAR: rimosso e registrato in audit | superata |
| Secondo fattore: attivazione, accesso con codice, azzeramento | superata (facoltativo in locale; l'obbligo è coperto solo dai test) |
| Hub irraggiungibile: pagina utilizzabile, bozza conservata | superata |

Non provati: altri browser, lettore di schermo, riapertura e chiusura dal browser.

## Checklist prima del go-live

- [ ] HTTPS, `APP_DEBUG=false`, segreti fuori dal repository
- [ ] Secondo fattore configurato da tutti gli operatori
- [ ] ClamAV attivo, `support:health` collegato a un avviso
- [ ] Backup pianificato e restore provato nell'ambiente di destinazione, allegati compresi
- [ ] Email con dominio verificato
- [ ] Tempi di conservazione e informativa definiti con il responsabile privacy
- [ ] Prova completa da browser: widget, risposta operatore, lettura cliente, isolamento tenant
