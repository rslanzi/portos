# Architecture

Portos (Support Desk) is a centralised help desk for several SaaS products: a modular Laravel monolith (the **Hub**, this repository) with its own database, a versioned REST API, a back office for operators and workers for asynchronous processing. The SaaS products reach it through the `support-sdk` Composer package, never through the database. Full specification: [development plan](development-plan.md).

> **Status:** phases 1-5 implemented (`Workspaces`, `Applications`, `Customers`, `Tickets`, `Notifications`, `Audit`, back office and `support-sdk`); not released yet; the rest is planned. See [implementation status](../IMPLEMENTATION_STATUS.md). The reasons are in the [ADRs](adr/README.md).

## System context

```mermaid
flowchart LR
    U[User in the SaaS] --> W["Widget (support-sdk)"]
    W --> S[SaaS backend]
    S -->|"HTTPS, API v1"| H[Hub]
    O[Operator] --> B[Back office]
    B --> H
    H --> D[(MySQL 8.4)]
    H --> F[Private storage]
    H --> Q[Queue]
```

The browser never talks to the Hub directly. The SaaS backend is the trust boundary for the external identity: it derives it from the authenticated user and the authorised tenant. If the Hub is unreachable, the SaaS keeps working.

## Modules

| Module | Owns | Main tables | Phase |
| --- | --- | --- | --- |
| [`Workspaces`](../app/Domain/Workspaces/README.md) | support organisations, members, roles, departments | `workspaces`, `workspace_users`, `departments`, `department_users` | P0 |
| [`Applications`](../app/Domain/Applications/README.md) | products, installations, credentials, categories, per-product access | `applications`, `installations`, `personal_access_tokens`, `categories`, `application_departments`, `application_users` | P0 |
| [`Customers`](../app/Domain/Customers/README.md) | customer boundaries and external identities | `customer_accounts`, `external_identities` | P0 |
| [`Tickets`](../app/Domain/Tickets/README.md) | ticket life cycle, conversation, attachments, history | `tickets`, `ticket_messages`, `attachments`, `ticket_events`, `ticket_read_receipts`, `ticket_sequences`, `idempotency_keys` | P0 |
| `Notifications` | emails and alerts to the people concerned | `notifications` | P0 |
| `Audit` | log of sensitive access, revocations and administrative actions | `audit_logs` | P0 |
| `KnowledgeBase` | articles per product, version and language | `knowledge_articles` | P1 |
| `Feedback` | features, votes, roadmap, product changelog | `features`, `feature_votes`, `feature_tickets` | P1 |
| `Sla` | policies, calendars, deadlines, breaches | `sla_policies`, `sla_instances` | P1 |
| `Integrations` | webhooks, external issues, inbound email | `webhook_endpoints`, `webhook_deliveries`, `integration_links` | P1/P2 |
| `Ai` | suggestions and assisted search, opt-in | to be defined | P2 |

`App\Models\User` is the operator; their membership of a workspace lives in `Workspaces`.

## Communication between modules

Arrows go from the dependent module to the module it depends on. `Audit` is omitted: every module calls it directly, in the same transaction, and it depends on nobody.

```mermaid
flowchart LR
    Applications --> Workspaces
    Customers --> Applications
    Tickets --> Workspaces
    Tickets --> Applications
    Tickets --> Customers
    Notifications -- "Tickets events" --> Tickets
    Notifications -- "recipients" --> Workspaces
    Notifications -- "recipients" --> Customers
```

- Reads across modules: through the owning module's Queries (and Eloquent relations), in the direction of the arrows.
- Writes: never in another module; react to its events, dispatched after commit.
- Contracts: introduced when a dependency must be inverted.
- Ticket creation, first message and history event: a single transaction in `Tickets`.
- `tickets.impact` (`low`, `medium`, `high`, nullable) is given by the customer; `priority` stays with the operator.
- A `resolved` ticket becomes `closed` by the operator or after 7 days without activity. Until then the customer can reopen it, only with an explicit request; replying is not enough.
- Internal notes generate no events that reach the customer.

## Entry surfaces

| Surface | Authentication | Code |
| --- | --- | --- |
| Widget API `/api/v1` | installation credential + user context | `app/Domain/{Context}/Http`, `Routes/api.php` |
| Back office | operator session, MFA required in production | `app/Filament/.../{Context}` (Filament, `/admin` panel) |

Endpoints and contract rules: section 6 of the plan; the formal schema is in [openapi.yaml](openapi.yaml).

## Authorisation and isolation

```
Workspace → Application → Installation → Customer account → External identity
```

- The API derives workspace, application and installation from the credential.
- Customer access is limited to their own tickets; the tenant view requires an explicit permission sent by the SaaS.
- Operator access is limited to assigned workspaces, products and departments.
- Policies live in the model's module; Queries apply the scope to lists, counts and searches too.

## Shared kernel

`app/Domain/Shared`, only what several modules use:

- base domain exception (with status and code for the API);
- immutable DTO with the request scope (workspace, application, installation).

States, priorities and author kinds belong to `Tickets`. The API error format is in `app/Http/ApiErrorRenderer`, registered in `bootstrap/app.php`.

## Asynchronous processing

Database queue and controlled polling in the MVP: notifications, attachment scanning, automatic closing (scheduler), cleanup of expired uploads and idempotency keys. Jobs are idempotent and start after commit. Redis and realtime only if measurements require them.

## External services

| Service | Used by | Behind a contract |
| --- | --- | --- |
| Email provider | `Notifications` | Laravel Mail/Notification |
| S3-compatible object storage (local in development) | `Tickets` | Laravel filesystem |
| ClamAV anti-malware scanner | `Tickets` | `AttachmentScannerContract` |
| Issue tracker, Sentry (P1/P2) | `Integrations` | to be defined |
| AI provider (P2) | `Ai` | to be defined |

## support-sdk

Composer package `rslanzi/saas-support-sdk`, in a separate repository ([ADR-0005](adr/0005-support-sdk-separate-repository.md)): HTTP client, user and tenant resolvers, Blade/Livewire components, configuration and tests. It has no ticket database and never exposes the token to the browser. The only tie to the Hub is the API v1 contract.

## Open decisions

| Topic | Current state |
| --- | --- |
| SDK distribution | public Git repository and Composer registry to be set up |
| Infrastructure | hosting, storage, email provider |
| Product policy | data retention, assignment rules, tenant visibility |

Full list: section 13 of the plan.
