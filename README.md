# Portos

**An open source help desk for teams that run more than one SaaS product.**

If you sell several web applications, support requests tend to scatter: an email inbox here, a contact form there, no history, and no way to tell which customer of which product is asking. Portos collects them in one place. Your users open and follow their requests from inside your application, without a second sign-in, and your team answers from a single inbox.

Portos is self-hosted: conversations and files stay on your server.

> **Early stage.** The core works and is covered by tests, but it has not run in production yet. See [what is missing](IMPLEMENTATION_STATUS.md).

![The inbox, with queues for open, assigned to me, to assign, waiting and resolved tickets](docs/screenshots/inbox.png)

<details>
<summary>More screenshots</summary>

**A ticket**: the conversation, with internal notes the customer never sees, beside the details.

![A ticket with its conversation, an internal note and the customer details](docs/screenshots/ticket.png)

**Dashboard**: counters and what needs attention first.

![The dashboard with ticket counters and the list of tickets to handle](docs/screenshots/dashboard.png)

</details>

## How it works

```mermaid
flowchart LR
    U[Your user] --> W[Support widget<br>inside your app]
    W --> S[Your app's backend]
    S -->|HTTPS API| P[Portos]
    O[Support team] --> P
```

1. You register each of your products in Portos and give every installation its own credential.
2. Your application tells Portos who the signed-in user is, and for multi-tenant apps which tenant they belong to. The browser never talks to Portos and never sees the credential.
3. Your team reads and answers in the back office. The user sees the reply in your application and gets an email.

A product, a customer and a user never see each other's data.

For Laravel applications the [`portos-sdk`](https://github.com/rslanzi/portos-sdk) package provides the widget and the client. Applications built with anything else can use the [REST API](docs/openapi.yaml) from their backend.

Install it with `composer require rslanzi/portos-sdk`.

## Features

**For your users**
- Open a request with category, description and attachments.
- Follow replies, answer back, reopen a solved request.
- Optionally let a company contact read the requests shared within their company.

**For your support team**
- One inbox for all products, with queues: open, mine, to assign, waiting, resolved.
- Assignment to people and departments, priority, state, full history.
- Internal notes that customers never see.
- Dashboard with what needs attention first.

**For whoever runs it**
- Several support organisations (workspaces), products and installations.
- Roles: agent, department manager, administrator.
- Second factor for operators (mandatory in production) and audit log.
- Virus scanning of attachments with ClamAV.
- Time zone and date format per workspace.
- English interface with an Italian translation.

Not there yet: knowledge base, SLA, automations, roadmap and feedback, integrations, inbound email.

## Words used in Portos

| Term | Meaning |
| --- | --- |
| Workspace | The organisation that provides support (you). |
| Product | One of your applications. |
| Installation | One running copy of a product (production, staging), with its own credential. |
| Customer | A company or account using an installation. |
| Operator | A member of your support team. |

## Try it on your computer

You need [Docker](https://www.docker.com), PHP 8.6 with [Composer](https://getcomposer.org), and [Node.js](https://nodejs.org) 22.

```bash
composer install
cp .env.example .env
vendor/bin/sail up -d
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate --seed
npm install && npm run build
```

Then, in a second terminal, start the worker that sends emails and scans attachments:

```bash
vendor/bin/sail artisan queue:work
```

Open <http://localhost/admin> and sign in with `admin@alfa.example.test` and password `password`.

The demo data creates two workspaces (`alfa` and `beta`), each with two products and an administrator and an agent (`agent@alfa.example.test`, and the same for `beta`). These accounts are for development only: **never load demo data in production.**

Emails are not sent by default, they are written to `storage/logs/laravel.log`. To see the interface in Italian set `APP_LOCALE=it` in `.env`.

## Your first ticket

The demo inbox starts empty. To fill it, pretend to be one of your applications:

1. In the back office open **Products**, choose a product, open one of its installations and issue a **new credential** with both permissions. Copy it: it is shown only once.
2. Run these commands:

```bash
export TOKEN='paste-the-credential-here'   # keep the quotes: it contains "|"

# Tell Portos who the user is
curl -X PUT http://localhost/api/v1/identity \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -H "X-Support-User-Id: 42" \
  -d '{"name": "Jane Doe", "email": "jane@example.test"}'

# Open a ticket for that user
curl -X POST http://localhost/api/v1/tickets \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" -H "X-Support-User-Id: 42" \
  -H "Idempotency-Key: first-ticket" \
  -d '{"category": "technical_support", "subject": "Export does not work", "message": "The PDF export never finishes."}'
```

3. Open **Inbox**: the ticket is there. Take charge of it and reply.

## Running it in production

Portos needs PHP, MySQL 8.4, a queue worker, the scheduler and ClamAV. Installation, updates, backups and monitoring are described in the [runbook](docs/runbook.md). Create your first workspace with:

```bash
php artisan support:create-workspace "Your company" your-company admin@your-domain.example
```

## Built with

PHP, [Laravel](https://laravel.com), [Filament](https://filamentphp.com) and MySQL.

## Documentation

- [Architecture](docs/architecture.md): modules and how they talk to each other.
- [API contract](docs/openapi.yaml): endpoints for your applications.
- [Runbook](docs/runbook.md): running it in production.
- [Decisions](docs/adr/README.md): why things are the way they are.
- [Development plan](docs/development-plan.md): where it is heading.
- [Changelog](CHANGELOG.md).

## Contributing and security

Ideas, bug reports and pull requests are welcome: start from [CONTRIBUTING.md](CONTRIBUTING.md). Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md), never in public issues.

## License

[GNU Affero General Public License v3.0 or later](LICENSE). You can use, change and host Portos; if you offer a modified version as a service, you must publish your changes.
