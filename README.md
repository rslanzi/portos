# Support Desk

Help desk centralizzato per più prodotti SaaS. Specifica in [docs](docs/piano-support-desk-laravel.md), [architettura](docs/architecture.md), [stato](IMPLEMENTATION_STATUS.md).

## Avvio in locale

Richiede Docker.

```bash
cp .env.example .env
vendor/bin/sail up -d
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate --seed
```

Al primo clone installare prima le dipendenze Composer. Back office: `http://localhost/admin`.

Operatori demo (solo sviluppo, password `password`): `admin@alfa.example.test`, `agent@alfa.example.test`, `admin@beta.example.test`, `agent@beta.example.test`.

## Controlli

```bash
vendor/bin/sail composer fix          # Rector, Pint, PHPStan, test
vendor/bin/sail composer check        # sola lettura, con coverage
vendor/bin/sail composer test:mutate  # mutation testing
```

## Processi in background

Email, scansione allegati, chiusura automatica e pulizie richiedono scheduler e worker (per la produzione: [runbook](docs/runbook.md)):

```bash
vendor/bin/sail artisan schedule:work
vendor/bin/sail artisan queue:work
```
