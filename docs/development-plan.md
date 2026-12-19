# Support Desk — Development plan and specification for AI coding agents

**Version:** 1.0 — initial proposal  
**Language:** Italian for the interface (translatable); English for documentation, code, APIs, tables and identifiers.  
**Working name:** Support Desk (product name: Portos).

## 0. Instructions for the AI receiving this document

Act as a senior Laravel engineer and software architect. Your task is to design and implement a centralised support platform, with a reusable package to integrate existing software. Use this file as product specification and work plan, not as a mere suggestion.

1. Before writing code, inspect the repository, any AGENTS.md, README, composer.json, lockfile, configuration, tests, conventions and the actual versions of PHP, Laravel and Livewire. Do not change existing projects without understanding their structure.
2. If the repository is empty, propose a scaffold consistent with stable, compatible versions verified in the official documentation; do not force upgrades on client software. If a decision is irreversible or needs credentials/external services, document it and ask for confirmation.
3. Turn the phases into verifiable tasks and implement them in order. Complete a working vertical slice before advanced features. Do not build only mockups or disconnected CRUD.
4. Apply KISS, SOLID where useful and Laravel conventions. Avoid microservices, superfluous dependencies and premature abstractions. Keep domain, interface and integrations separate.
5. For each phase create migrations, models, policies, validation, services/actions, UI, tests and documentation where needed. Leave no critical TODOs or fake implementations in delivered code.
6. Write automated tests, run the suites and the configured formatter; fix regressions. Report commands run, actual results, limitations and changed files. Do not claim tests passed if they were not run.
7. Keep README, CHANGELOG, API documentation, package installation instructions and a progress file (e.g. IMPLEMENTATION_STATUS.md) with done, blockers, next steps and decisions up to date.
8. Do not implement every future integration automatically. P1/P2 features are to be planned and activated later; they are part of the project but must not hinder the MVP.
9. Put no secrets in repositories, use no real customer data for demos or tests, perform no destructive operations or production deploys without authorisation.
10. On the first run deliver: technical inventory, decisions/assumptions, proposed structure, phase plan, then start phase 1 if the context allows. If you must stop, state exactly where to resume.

## 1. Context and goals

The client owns several SaaS products built with Laravel, Blade and Livewire. Some are multi-tenant, others are not. Users must open and follow support requests from within their software, without a second sign-in. The support team must work in one independent platform.

Goals:
- A single help desk for all products, customers and installations.
- Native experience inside the SaaS, with a widget installable through Composer.
- Technical support, bugs, feature requests, sales requests, billing, training and other configurable categories.
- History, two-way messages, attachments, notifications and traceability.
- Possibility of offering the help desk to other software houses.
- Product roadmap and feedback, documentation, automations, SLA and AI in later phases.

Non-goals for the MVP: live chat, migration of existing tickets, replacing CRM/ERP, billing for the help desk platform, automatic AI replies, marketplace, integration with every external service.

## 2. Architecture and projects

Two separately versioned projects (or initially a monorepo with clear boundaries and separate package publishing):

- **support-desk:** independent Laravel application, own database, versioned REST API, operator back office, workers for email/notifications.
- **support-sdk:** Composer package installed in each SaaS. Contains HTTP client, configuration, identity resolvers, Blade/Livewire components, templates and tests.
- **Existing SaaS:** keep their own authentication, database, authorisation and tenancy. They never access the help desk database directly.

```mermaid
flowchart LR
  U[User in the SaaS] --> W[Blade and Livewire widget]
  W --> S[SaaS backend + Support SDK]
  S -->|HTTPS API v1| H[Laravel Support Desk]
  O[Operator] --> B[Back office]
  B --> H
  H --> D[(Central database)]
  H --> F[Private attachment storage]
  H --> Q[Queue and notifications]
```

### Proposed stack
- Laravel + PHP, in versions compatible with the verified environment.
- Blade/Livewire for the SDK; Alpine.js only if needed, without duplicating existing dependencies.
- Filament for the back office, if compatible with the chosen versions; custom pages for inbox and conversations.
- MySQL 8.4: the only supported and tested engine.
- Laravel Sanctum or a verified equivalent for server-to-server credentials, with scopes, rotation and revocation.
- Database queue and controlled polling in the MVP; Redis/Horizon, realtime/Reverb only if needed.
- Laravel filesystem with private local storage in development and S3-compatible object storage in production.
- Pest or PHPUnit according to the project, formatter consistent with the repository.

### Module boundaries
Identity & Tenancy; Applications & Installations; Tickets; Conversations & Attachments; Teams & Routing; Notifications; Audit; Knowledge Base; Product Feedback; SLA; Reporting; Integrations; AI. Start with a modular monolith and asynchronous processing, not distributed services.

Example layout (adapt to the repository style):
```text
support-desk/
  app/
    Domain/
      Identity/
      Applications/
      Tickets/
      Notifications/
      Feedback/
    Http/Controllers/Api/V1/
    Http/Requests/
    Http/Resources/
    Policies/
    Filament/
    Jobs/
  database/migrations/
  tests/Feature/
  tests/Unit/
  docs/
support-sdk/
  src/
    SupportServiceProvider.php
    Contracts/
    Context/
    Http/
    Livewire/
  config/support.php
  resources/views/
  resources/lang/
  tests/
  composer.json
  README.md
```

## 3. Tenancy, identity and permissions model

Do not confuse the owner of the help desk with the SaaS's customer company.

- **Workspace:** organisation that runs support (today the client; tomorrow other software houses). MVP: one initial workspace, with isolation modelled from the start.
- **Application:** SaaS product registered in the workspace.
- **Installation:** a specific instance/environment of the product. One credential per installation. Keep production, staging and test separate.
- **Customer account:** customer boundary of an installation; in multi-tenant software it matches the external tenant. In non-multi-tenant software use a technical account per installation or an explicitly resolved account, BUT do not automatically extend visibility to all users.
- **External identity:** SaaS user. Identify with stable keys of the source system, not with email. The same ID or email in different installations/tenants does not imply the same person.
- **Agent:** internal help desk user with workspace membership, role and access to assigned products/departments.

The customer identity must be derived in the SaaS backend from the authenticated user and the actually authorised tenant; never trust IDs sent by the browser. Resolve the context again on every Livewire action. The Hub API derives workspace/application/installation from the credential, not from freely selectable parameters.

| Role | Access |
|---|---|
| Customer | Creates, reads and replies to own tickets |
| Company contact | Optionally reads tickets shared within their account/tenant, only if the SaaS grants that permission |
| Operator | Tickets of authorised products/departments; replies, notes, assignments |
| Department manager | All department tickets, reports, escalation and assignments |
| Workspace administrator | Configuration, operators, applications, categories, audit of their workspace |
| Platform administrator | Technical management of workspaces; content access not implicit, to be governed and audited |

Default: visibility private to the requester; tenant visibility is a configurable choice, never enabled automatically. Do not trust public Livewire properties, emails, IDs or roles coming from the client. Apply policies to filters, counts, exports, searches, attachments and jobs too. Handle access revocation, tenant switching and disabled users.

## 4. Functional requirements

Priorities: **P0 = mandatory MVP**, **P1 = next version**, **P2 = later evolution**.

### 4.1 SaaS widget (P0)
- Configurable support button (position, colour, label, optional logo); responsive drawer or modal, keyboard accessible.
- Home: new request, previous requests, unread replies badge; link to guides when available.
- Opening: category, subject, description, optional attachments. Category-dependent fields later.
- Filterable list with simple search, state, identifier, last update and pagination.
- Detail: timeline of public messages, reply, authorised attachment download, state, possible reopening.
- Loading state, explicit errors, safe retry, double submission prevented. Keep the draft text on error; never claim success without server confirmation.
- Automatic identification of product, installation, requester and tenant. For diagnostic context send only allowed fields: route or module (without sensitive query), application version, optional correlation ID; optional browser and screenshot, avoiding automatic capture of page content.
- An unavailable help desk must not prevent the normal working of the SaaS.

### 4.2 Operator inbox (P0)
- Dashboard with new, in progress, waiting, resolved and unassigned, limited to one's permissions.
- Compact inbox with search and filters by product, company, category, state, priority, assignee and department.
- Ticket detail with conversation, customer data, context, event timeline, state, priority and assignment.
- Public reply with attachments; separate, clearly distinct internal note.
- Assign a ticket to department and operator, move between authorised departments, update state and priority.
- Management of categories and products, roles and operators, installation credentials, audit history.
- Email notifications to the people concerned: new request, new public reply, assignment. Internal notifications for unread replies.
- Bulk actions, tags, macros, saved views, reply templates and advanced concurrent editing detection: P1.

### 4.3 Classification and workflow (P0)
Categories configurable per product:
- technical_support
- bug_report
- feature_request
- commercial
- billing
- training
- other

Category and department are distinct; initial rules route to the Support, Development, Product, Sales, Administration or Customer Success queues. Fallback: unassigned inbox. Priority: low, normal (default), high, urgent. The customer may state the impact (`impact`: low, medium, high; optional); only authorised operators/rules set the operational priority.

States:
```text
new -> assigned -> in_progress
in_progress -> waiting_customer | waiting_internal | resolved
waiting_customer / waiting_internal -> in_progress | resolved
resolved -> closed | in_progress (reopening allowed)
closed -> terminal; a new request may be linked
```
Allow direct resolution from new/assigned when appropriate; define transitions explicitly in a service and test them. Reassignment must not silently reset the state. A customer reply in waiting_customer => in_progress. A resolved ticket is reopened only with an explicit request, never with a plain reply. Closing (P0): manually by an operator, or automatically after 7 days without activity. Avoid destructive deletion of tickets in ordinary use.

### 4.4 SLA and automations (P1)
- Policies per product, category, priority and optionally customer plan.
- First public operator response time and resolution time; internal notes and automatic receipts do not count as first response.
- Working calendar, time zone, holidays, configurable pause in waiting_customer; define precisely the semantics of reopened tickets and keep a history of breaches.
- Event rules with assignment, priority, tags, alerts/escalation, without loops; idempotent jobs.
- Canned replies, optional CSAT and reports.

### 4.5 Bugs and product feedback (P1)
- A bug ticket can link to an internal or external issue, with ticket state separate from development state.
- Several requests/tickets can link to one feature. Never merge customer data or conversations automatically.
- Feature entity per product, sanitised description, distinct interest/votes per authorised identity, states proposed/evaluating/planned/in_development/released/declined.
- Roadmap private by default; selective publishing and visibility configurable per account/product.
- Changelog and release notification to interested people. Never expose names or tickets of other customers.

### 4.6 Knowledge base and integrations (P1/P2)
- Articles per product/version/language, drafts, publishing, search and controlled visibility.
- Signed webhooks with retries and dead-letter/controlled replay; GitHub/GitLab issue sync; Sentry reference.
- Inbound email/reply-to with safe ticket correlation and sender verification, not relying on the subject alone; define anti-spam, attachment and forwarding handling.
- Reporting, CSAT, authorised exports, anonymised where appropriate.

### 4.7 AI (P2)
- Suggestions for category, priority, tags, draft replies and summaries.
- Assisted search in the product's knowledge base, with sources; duplicate ticket suggestions.
- Assistant before opening a ticket, always with the option of reaching an operator.
- AI opt-in per workspace, human supervision before sending external replies or changing states/permissions, cost control, technical log without unnecessary sensitive content.
- Retrieval of documents and tickets strictly filtered by authorisation before sending context to the model. Treat text and attachments as untrusted data: prevent prompt injection, cross access and unauthorised actions. No secrets or excess data to the provider. AI must never be required to open a ticket.

## 5. Proposed data model

Use unpredictable central IDs for API resources (e.g. ULID), foreign keys, indexes and constraints consistent with the engine, UTC timestamps. The listed fields are the core: complete them in migrations and document choices.

| Table | Essential fields/relations |
|---|---|
| workspaces | id, name, slug, settings, active |
| applications | id, workspace_id, name, slug, active, config |
| installations | id, application_id, external_key, environment, active |
| api_credentials | installation_id, token digest/Sanctum handling, scopes, expires_at, revoked_at, last_used_at |
| customer_accounts | id, installation_id, external_tenant_id nullable, account_key non-null, name, active |
| external_identities | id, customer_account_id, external_user_id, name, email, active |
| users | internal operators |
| workspace_users | workspace_id, user_id, role |
| departments | id, workspace_id, name |
| department_users | department_id, user_id |
| application_departments | application_id, department_id |
| application_users | application_id, user_id (if needed for fine-grained access) |
| categories | id, application_id, key, label, default_department_id, active, sort_order |
| tickets | id, workspace_id, application_id, installation_id, customer_account_id, requester_id, category_id, department_id, assignee_id, reference, subject, state, impact, priority, visibility, diagnostic_context, first_response_at, resolved_at, closed_at, last_activity_at, timestamps |
| ticket_messages | id, ticket_id, author_kind, author_external_id nullable, author_agent_id nullable, visibility public/internal, body, timestamps |
| attachments | id, message_id, storage_key, filename, mime, size, scan_status, timestamps |
| ticket_events | id, ticket_id, actor, event_type, minimised metadata, occurred_at |
| ticket_read_receipts | ticket_id, reader_kind, reader_id, last_read_at |
| idempotency_keys | installation_id, actor/context, operation, key, request_hash, response_reference, expires_at |
| notifications | recipient, channel, event reference, delivery status, timestamp |
| sla_policies / sla_instances | P1: policy, calendar, deadlines, pauses, breaches |
| canned_responses / tags | P1: replies, tags and relations |
| features / feature_votes / feature_tickets | P1: roadmap and request linking |
| knowledge_articles | P1: article, audience, language, product, version, state |
| webhook_endpoints / webhook_deliveries | P1/P2: endpoint, events, attempts and status |
| integration_links | P1/P2: provider, external issue/object, ticket or feature mapping |

Constraints and indexes:
- Unique slug per workspace; installation external_key per application; account_key per installation; external_user_id per account; external IDs stored as opaque strings.
- A canonical non-null account_key avoids duplicates when there is no tenant; the sentinel account and real tenants must never collide.
- Human-readable reference unique per workspace (e.g. SD-000123, concurrency-safe generation). Neither the public ID nor the reference replaces authorisation.
- A single author kind per message; internal notes not reachable from the customer API.
- Consistency between workspace/application/installation/account/user and assignee/department: database constraints where possible and atomic application checks; test crossed references.
- Indexes on application_id/state/last_activity_at, customer_account_id/requester_id, assignee_id/state, ticket_id/created_at; choose real indexes from the queries.
- Use transactions for ticket + first message + event creation and for state changes. Notifications/jobs only after commit; deduplicate processing.

## 6. REST API v1 (initial contract)

Base URL: /api/v1. JSON, HTTPS, explicit versioning. Server-to-server API for the widget only; filters and pagination with limits. The back office uses sessions, policies and the same domain services without public admin APIs.

| Method and path | Purpose |
|---|---|
| GET /widget/config | Categories, branding, enabled features |
| GET /tickets | Authorised list of the requester (or account if explicitly allowed) |
| POST /tickets | Create ticket and initial message |
| GET /tickets/{ticket} | Public detail and metadata |
| GET /tickets/{ticket}/messages | Paginated public messages |
| POST /tickets/{ticket}/messages | Add a public reply |
| POST /tickets/{ticket}/reopen | Reopening request, with policy |
| POST /tickets/{ticket}/read | Mark as read, idempotent |
| POST /uploads | Authorised temporary upload for a ticket or new request |
| GET /attachments/{attachment}/download | Protected stream or private temporary URL |
| GET /articles | P1: authorised documentation |

### Authentication and context
The private credential identifies the single installation and its permissions. The authenticated SaaS backend sends on every request a user/tenant context derived server-side. The context format must be consistent for GET and POST: proposed, dedicated headers for identifiers and minimal permissions, optional profile in an authenticated sync request. The AI must define the concrete contract and document it in OpenAPI. No secrets or PII in query strings; do not use the SaaS user's token as Hub token. The Hub must check binding and scope on every request; the SaaS is the trust boundary for the external identity. Manage separate, revocable credentials, with audit and rotation. A compromised credential must stay confined to its installation; limit profile sync and delegated attributes.

Example POST /tickets (authenticated context deliberately left out of the body):
```json
{
  "category": "bug_report",
  "subject": "PDF export error",
  "message": "The export does not complete.",
  "context": {
    "module": "invoices",
    "app_version": "1.2.0",
    "correlation_id": "example-request-001"
  },
  "upload_ids": []
}
```
201 response:
```json
{
  "data": {
    "id": "01JEXAMPLE00000000000000000",
    "reference": "SD-000123",
    "subject": "PDF export error",
    "state": "new",
    "priority": "normal",
    "category": "bug_report"
  }
}
```
IDs and values are illustrative. Define explicit resources: do not serialise Eloquent models as a whole.

- Idempotency-Key header for creating and sending messages; an equivalent repeat creates no duplicates; same key with a different payload => 409. Documented TTL, database constraint and transactions for concurrency.
- Consistent JSON errors: code, message, errors per field, request_id; statuses 401, 403/404 consistent with resource confidentiality, 409, 422, 429 (Retry-After where applicable), 5xx.
- Package retries only for transient errors and idempotent operations, backoff with jitter and configurable timeouts. Distinguish timeout, no connectivity, validation and authorisation errors.
- Attachments: temporary upload with expiry, limit and context binding; consumed once in the message transaction; orphan files cleaned up. Accept no arbitrary paths/URLs. Download links short-lived, scope and visibility checked.
- Keep docs/openapi.yaml with schemas, authentication, examples, errors, pagination and versioning; SDK/Hub contract tests.

## 7. support-sdk package

The package holds no parallel ticket database. The SaaS is the server-side proxy to the central service.

Proposed interfaces:
```php
interface UserContextResolver
{
    public function resolve(): ExternalUserContext;
}
interface TenantContextResolver
{
    public function resolve(): ?ExternalTenantContext;
}
```
DTOs are immutable, typed and hold only the necessary data. The resolver uses the SaaS's guard and tenancy, not parameters passed by the widget. If tenancy is required but not resolved, deny operations; distinguish this from an application declared non-multi-tenant.

Example configuration to implement (Composer namespace/name to be defined):
```php
return [
    'enabled' => env('SUPPORT_ENABLED', true),
    'api_url' => env('SUPPORT_API_URL'),
    'api_token' => env('SUPPORT_API_TOKEN'),
    'application_id' => env('SUPPORT_APP_ID'),
    'installation_id' => env('SUPPORT_INSTALLATION_ID'),
    'user_resolver' => App\Support\UserResolver::class,
    'tenant_resolver' => App\Support\TenantResolver::class,
    'tenancy_required' => false,
    'widget' => [
        'position' => 'bottom-right',
        'primary_color' => '#0f766e',
        'locale' => 'it',
    ],
];
```
application_id and installation_id are verification settings, not authoritative sources of API scope. Example final installation (after the package is published, commands not yet available):
```bash
composer require yourcompany/support-sdk
php artisan vendor:publish --tag=support-config
```
```blade
<livewire:support.widget />
```
Register component/service provider according to the actual Livewire versions. Provide a fallback and compatibility matrix (for example support several majors only if tested). Avoid CSS/JS collisions: isolated assets, configurable overrides, compatibility with the host design, no unnecessary global dependency. Never expose the token in HTML, public Livewire properties, serialised closures, logs or payloads. Removing the widget must not affect the SaaS.

## 8. Security, privacy and non-functional requirements

These requirements are mandatory from P0:
- Object-level access checks (also when enumerating valid IDs), scope on every query and policies in actions. No cross-tenant, cross-installation or cross-workspace access.
- Back office authentication with session protection, CSRF, password hashing and MFA at least before production; rate limits per credential/user and operation.
- Format/length validation; output escaping, possible Markdown/HTML sanitising; scripts blocked in messages. Never use customer content as commands or executable templates.
- Private attachments, count/size/type limits decided server-side, random naming, not executable, download as attachment and anti-malware checks before availability in production. Proposed MVP policy: max 5 files / 10 MiB each, PDF, PNG, JPEG, TXT; changeable after review. Reject HTML/SVG/executables by default. No direct public access.
- Encrypted transport, secret manager or protected configuration, encrypted backups with tested restore. Debug disabled in production and no stack traces exposed.
- Diagnostic minimisation through an allowlist; no passwords, access tokens, cookies, full queries, automatic screenshots, unnecessary personal data.
- Retention, export/rectification/erasure or anonymisation policy agreed with the privacy officer before go-live. Do not promise automatic legal compliance; define roles, providers, notices and applicable procedures.
- Audit of sensitive administrative access, revocations and ticket actions, with minimised data and protection from unauthorised changes. Internal notes never in notifications, searches, exports or serialisations on the customer side.
- Asynchronous queues for notifications; traceable errors and limited retries. Monitoring of latency, 5xx, queue backlog, failed jobs, storage and expired uploads.
- Accessibility: focus trap in the modal, focus restored, keyboard, labels, contrast, state announcements, responsive. Italian UI, i18n ready and local dates.
- Initial performance: pagination, no N+1, indexed queries; proposed target P95 < 500 ms for API reads under a nominal load to be defined, excluding uploads and network. Measure, do not promise SLAs without data.
- Backups, restore drill, health/readiness endpoints that expose no sensitive detail, runbook, separate environments and repeatable deployment configuration.

## 9. Interface and navigation

Sober, recognisable and customisable design; do not copy proprietary products.

Back office: side menu with Dashboard, Inbox, Customers, Applications/Installations, Departments/Operators, Categories, Settings and Audit. Add SLA, Roadmap, Knowledge base, Changelog, Reports and Integrations when available. Show no links to unimplemented modules.

Inbox: on desktop list on the left and detail on the right, separate screens on small desktop/mobile. Filters persisted per session; unread and priority indicators not based on colour alone. Composer: Reply to customer / Internal note tabs with distinct style, confirmation where appropriate.

Widget: in the SaaS, unobtrusive button; menu with new request, my requests, guides (when active). Focus on the opening and reply flow. No second sign-in and no administrative screen in the widget.

## 10. Implementation plan

| Phase | Priority | Deliverable | Acceptance gate |
|---|---|---|---|
| 0. Discovery | P0 | Version inventory, stack and tenancy ADRs, repository and test plan | Compatible dependencies, open decisions and boundaries agreed |
| 1. Foundations | P0 | Hub scaffold, migrations, workspaces/applications/installations/accounts, users/roles, demo seeds, credentials and policies | Operator sign-in, isolation and credentials tested |
| 2. End-to-end tickets | P0 | API v1, domain services, state machine, messages, events, idempotency, uploads and API resources | Creation, reading, reply and transitions tested; cross-tenant attempts denied |
| 3. Back office | P0 | Inbox, detail, notes, filters, assignments, dashboard, configuration | An operator can take charge and reply; private notes protected |
| 4. SDK + pilot | P0 | Package, resolvers, widget, installation in non-tenant and multi-tenant test SaaS | Full user journey without an extra sign-in; tenant switching and outage tested |
| 5. Hardening and go-live | P0 | Notifications, file scanning, MFA, audit, backup/restore, CI/CD, monitoring, operational documentation | Green suite, restore verified, security checklist; pilot release approved |
| 6. Efficiency | P1 | SLA, automations, macros, CSAT, reports, KB | Deadlines tested, traceable rules, content visible only to authorised people |
| 7. Product management | P1 | Bug linking, features, votes, roadmap and changelog | Grouping without leakage; selective publishing |
| 8. Integrations and AI | P2 | Webhooks, issue sync, inbound email, assistant and AI suggestions | Idempotency, cost control, supervision, security and isolation tests |

Every gate requires real tests and documentation. Phases 6–8 are not prerequisites for launch. No deadline or cost is estimated without knowing team, repository and infrastructure.

## 11. Tests and MVP acceptance criteria

Mandatory, preferably feature/integration tests besides unit tests:
1. Two applications, two installations per application, two tenants in the same installation and at least two demo workspaces. Verify that equal external IDs/emails do not merge identities.
2. An authenticated user creates a ticket from a non-multi-tenant SaaS, attaches an allowed file and receives a reference; another user cannot read it.
3. A tenant A user creates a ticket; tenant B cannot read/reply/reopen/download, even knowing the ID. A tenant switch during the session is detected by the resolver.
4. A revoked, expired or other-installation credential cannot access. A read-only scope cannot create tickets.
5. A company contact with permission sees only the allowed shared tickets; revocation removes access. The private default works.
6. An authorised operator replies and assigns; an unauthorised operator sees no tickets, counts, search results, attachments or reports of other products/workspaces.
7. An internal note does not appear in payloads, widget, badges, emails or customer export. An internal attachment cannot be downloaded by the customer.
8. Category, priority and transition validation; the customer cannot set operator roles/arbitrary states. A reply resumes a waiting ticket; reopening follows the policy.
9. Double click, retry after timeout and concurrent requests with the same key do not duplicate tickets/messages/notifications. A different payload with the same key is a conflict.
10. Oversized files, disallowed MIME, another user's upload ID, quarantined files, path traversal and XSS are rejected or neutralised; expired temporary uploads are cleaned.
11. Hub offline: the SaaS stays navigable; draft kept, clear message, retry does not duplicate; no false success notification.
12. Paginated messages and tickets, last-update ordering and search work; no N+1 in the main views.
13. Mobile and desktop UI, keyboard navigation, empty/error/loading screens and Italian localisation.
14. Backup and restore in a non-production environment; new migrations and upgrades verified; no secrets in logs or HTML.
15. Hub + SDK suites on the declared PHP/Laravel/Livewire matrix; at least two small test host projects or pilot installations for tenancy.

## 12. Technical deliverables and Definition of Done

- Working Hub repository and separately installable package.
- Local READMEs, .env.example without secrets, instructions for bootstrap, migrations, seeds, worker, scheduler and tests.
- Fictitious seeds for operators, products, installations, tenants, categories and tickets; no demo credentials reusable in production.
- OpenAPI documentation, SDK integration guide with non-tenant and tenant resolver examples, compatibility matrix.
- ADRs for architectural decisions and the authorisation model; up-to-date entity/relationship diagram.
- CI with tests, formatter/static analysis where configured, dependency scan, verified build.
- Runbook for deploy, backup/restore, monitoring, token revocation/rotation, common errors, migration-compatible rollback.
- Implementation status with tests actually run, limitations and excluded activities.
- Feature demonstrable from the browser in a test environment: opening from the widget, operator reply, customer read, tenant isolation.

Done = real end-to-end feature, authorisation checks, automated tests passed, no critical TODOs, documentation up to date and no known regression. A demo with fake data is not a working MVP; do not call the system production-ready before gate 5 and the client's verification.

## 13. Decisions still to be confirmed

The AI must keep these decisions changeable and not treat them as approved:
- Repository, domain and final branding.
- Laravel/PHP/Livewire versions and tenancy system of each product, guards, design system.
- Hosting, storage, email provider, attachment scanner, expected user/ticket volume.
- Real roles and access of company contacts, visibility of shared tickets, assignment rules.
- Retention limits and periods, SLA calendar, notifications.
- Choice of Filament and compatible version; MVP polling versus realtime.
- Future commercialisation: workspace onboarding, billing and self-service outside the MVP.
- AI provider and external services, privacy and cost assessment: opt-in and only in the planned phases.

**Recommended order:** first build a complete journey on one pilot product, verify isolation and tenancy on a second product, then roll out the SDK to the other SaaS. Do not start from roadmap, AI or automations before the core works reliably.
