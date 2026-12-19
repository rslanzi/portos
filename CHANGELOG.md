# Changelog

All notable changes to this application are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Every pull request with a change users, operators or other developers notice adds a line to `Unreleased`, under Added, Changed, Deprecated, Removed, Fixed or Security. A release turns `Unreleased` into a dated version.

## [Unreleased]

### Added

- Settings page: workspace administrators choose the time zone and date format of the back office.
- Open source under AGPL-3.0-or-later, with contribution and security policies.
- Back office: named Portos, new look with its own theme; inbox queues with counters (open, mine, to assign, waiting, resolved, all); menu badge for tickets to assign; dashboard counters that open the matching list and a "To handle" table.
- Operators that belong to an active workspace can sign in to the back office at `/admin`.
- Data model for workspaces, departments, products, installations, categories, customer accounts and external identities, with demo data (`db:seed`).
- Per-installation API credentials with scopes, expiry and revocation.
- REST API `/api/v1` for SaaS backends: user sync, widget configuration, tickets, messages, reopening, read marks, uploads and downloads. Contract in `docs/openapi.yaml`.
- Back office times are shown in local time (`APP_DISPLAY_TIMEZONE`, default Europe/Rome).
- Customers of products without tenants are labelled as such; "Take charge" shows only when it changes something.
- The API tells when an attachment was removed as unsafe (`removed`).
- Email notifications: operators on new tickets, replies and assignments; requesters on public replies, without ticket content.
- Attachment virus scanning with ClamAV; infected files are removed.
- Second factor for operators, **BREAKING** required in production: each operator enrols at the next sign in.
- Audit log of sensitive actions for workspace administrators.
- Operator profile page.
- Commands `support:create-workspace`, `support:reset-mfa`, `support:health` and an operations runbook.
- **BREAKING** A queue worker, the scheduler and `SCANNER_DRIVER=clamav` are needed: without them no email is sent and attachments stay unavailable in production. Run the new migrations.
- Back office: dashboard counters, ticket inbox with search and filters, ticket page with replies, internal notes, attachments, assignment, priority and state changes.
- Back office configuration for administrators: products, installations and their credentials, categories, departments, operators and customer accounts.
- Ticket workflow with history; resolved tickets close automatically after seven days without activity. Requires a queue worker and the scheduler.

### Changed

- **BREAKING** The default language is now English: set `APP_LOCALE=it` to keep Italian. New products get their default categories in the configured language.

- Back office: the ticket page shows the conversation beside the details, replies open in a side panel, assignment, priority and state are under "Manage"; the menu is grouped. Resolved tickets no longer count as unassigned. Deploys must run `npm run build`.

- **BREAKING** The application uses MySQL instead of SQLite: update the `DB_*` values in your `.env` from `.env.example`.

### Fixed

- Requests arriving at the same moment no longer fail with a server error when a repeated submission follows a failed one, or when two administrators remove or demote each other.
