# Portos

Open source help desk for teams that run more than one SaaS product: one inbox, with each product's customers kept apart.

SaaS applications built with Laravel connect through the `support-sdk` package, which adds a support widget and talks to Portos server to server ([API contract](docs/openapi.yaml)).

> Early stage: not yet used in production.

## Features

- Ticket inbox with queues, assignment, priority, internal notes and history.
- Several workspaces, products and installations, with isolated customer accounts.
- Attachments scanned with ClamAV, email notifications, audit log.
- Mandatory second factor for operators.

## Run it locally

Requires Docker, PHP 8.6 and Composer, and Node.js 22.

```bash
composer install
cp .env.example .env
vendor/bin/sail up -d
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate --seed
npm install && npm run build
```

The interface is in English; set `APP_LOCALE=it` in `.env` for Italian.

Open `http://localhost/admin`. Demo operators (development only, password `password`): `admin@alfa.example.test`, `agent@alfa.example.test`, `admin@beta.example.test`, `agent@beta.example.test`.

Emails, attachment scanning and automatic closing also need:

```bash
vendor/bin/sail artisan queue:work
vendor/bin/sail artisan schedule:work
```

For production see the [runbook](docs/runbook.md). Never seed demo data there.

## Documentation

[Architecture](docs/architecture.md), [decisions](docs/adr/README.md), [development plan](docs/development-plan.md), [changelog](CHANGELOG.md).

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Report vulnerabilities as described in [SECURITY.md](SECURITY.md), not in public issues.

## License

[GNU Affero General Public License v3.0 or later](LICENSE).
