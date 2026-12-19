# Project Contexts

Support Desk (product name: Portos): a centralised help desk (the Hub) for several Laravel SaaS products, connected through the `support-sdk` package over a server-to-server API. Specification: `docs/development-plan.md`. Full map: `docs/architecture.md`. This repository holds the Hub; the SDK is not a module of the application.

## Bounded contexts

Planned ([ADR-0001](docs/adr/0001-bounded-context-map.md)): create a folder only when needed, after the user confirms.

| Context | Owns | Talks to |
| --- | --- | --- |
| `Workspaces` | workspaces, members and roles, departments | - |
| `Applications` | products, installations, API credentials, categories, per-product access | `Workspaces` |
| `Customers` | customer accounts, external identities | `Applications` |
| `Tickets` | tickets, messages, attachments, events, read receipts, idempotency, workflow | `Workspaces`, `Applications`, `Customers` |
| `Notifications` | emails and internal alerts | `Tickets` events; recipients from `Workspaces`, `Customers` |
| `Audit` | log of sensitive access, revocations, administrative actions | none (called by all; `AuditScopeContract` implemented by `Workspaces`) |

P1/P2, not to be implemented now: `KnowledgeBase`, `Feedback`, `Sla`, `Integrations`, `Ai`. Reporting is Queries in the owning modules, not a context.

## Glossary

- **Hub**: this application. **SDK**: the `support-sdk` package installed in each SaaS.
- **Workspace**: organisation that provides support. It is not the SaaS's customer company.
- **Application**: SaaS product registered in a workspace.
- **Installation**: instance/environment of a product, with its own credentials.
- **Customer account**: customer boundary of an installation (external tenant, or a technical account when the SaaS is not multi-tenant).
- **External identity**: SaaS user, identified by stable IDs (opaque strings), never by email.
- **Requester**: external identity that opens the ticket. **Agent**: internal operator (`App\Models\User`).
- **Department**: work queue. **Category**: per-product classification; distinct from the department.
- **Reference**: human-readable ticket code (`SD-000123`), unique per workspace.
- **Internal note**: message visible to operators only.

## Project-specific rules

### Isolation and identity

- Workspace, application and installation come only from the API credential, never from request parameters.
- User/tenant context comes from the SaaS backend; the Hub checks binding and scope on every request.
- Every query, count, search, export, download and job is filtered by scope. Out-of-scope resource: `404`.
- Default ticket visibility: private to the requester. Tenant sharing is explicit.
- Internal notes and their attachments never reach the customer (API, email, badges, export).
- Cross-access tests are mandatory: workspace, installation, tenant, requester.

### Data and workflow

- Public IDs are ULIDs; timestamps are UTC; IDs and emails repeated across installations do not mean the same person.
- `account_key` is always set; the sentinel key never collides with real tenants.
- State transitions live only in `Tickets/StateMachines`: `new`, `assigned`, `in_progress`, `waiting_customer`, `waiting_internal`, `resolved`, `closed` (terminal).
- Priority: `low`, `normal` (default), `high`, `urgent`; set only by an operator or a rule.
- Impact (`impact`): `low`, `medium`, `high`, optional, given by the customer; it does not change the priority.
- Closing a `resolved` ticket: manually by an operator, or automatically after 7 days without new activity.
- Reopening is explicit only: a reply does not reopen a `resolved` ticket; replies on `resolved` and `closed` are refused (`409`).
- Ticket and message creation: `Idempotency-Key` header; same key with a different payload = `409`.
- Attachments: private disk, at most 5 files of 10 MiB, PDF/PNG/JPEG/TXT, temporary uploads that expire.
- No destructive deletion of tickets in ordinary use.

### Database

- MySQL 8.4, in development, test and production.

### API

- Only `/api/v1`, server-to-server; the back office uses sessions and the same Actions/Queries.
- Contract in `docs/openapi.yaml`, updated with every endpoint change.
- User context in the `X-Support-*` headers; identity synced with `PUT /identity` ([ADR-0004](docs/adr/0004-widget-api-contract.md)).
- Errors: `code`, `message`, `errors`, `request_id`. Pagination: `page`, `per_page` (max 100).
- Every customer read goes through `Tickets/Queries/CustomerTickets`.
- HTTP tests: `mutates()`, not `covers()` (it would limit coverage).

### Language

- Code, API, tables, identifiers and documentation are in English.
- The interface is translated: English source strings in `__()`, Italian translations in `lang/it.json`.

### Scope

- MVP (P0) first: a working vertical slice, no mockups or disconnected CRUD. P1/P2 only on request.
- Back office in Filament (`/admin`), credentials with Sanctum ([ADR-0003](docs/adr/0003-filament-and-sanctum.md)).
- Filament with `strictAuthorization()`: every policy declares all the abilities used; every resource filters with its own module's Query.
- Fictitious data only in seeds, tests and demos.
