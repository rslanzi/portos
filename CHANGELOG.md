# Changelog

All notable changes to this application are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Every pull request with a change users, operators or other developers notice adds a line to `Unreleased`, under Added, Changed, Deprecated, Removed, Fixed or Security. A release turns `Unreleased` into a dated version.

## [Unreleased]

### Added

- Operators that belong to an active workspace can sign in to the back office at `/admin`.
- Data model for workspaces, departments, products, installations, categories, customer accounts and external identities, with demo data (`db:seed`).
- Per-installation API credentials with scopes, expiry and revocation.
- REST API `/api/v1` for SaaS backends: user sync, widget configuration, tickets, messages, reopening, read marks, uploads and downloads. Contract in `docs/openapi.yaml`.
- Back office: dashboard counters, ticket inbox with search and filters, ticket page with replies, internal notes, attachments, assignment, priority and state changes.
- Back office configuration for administrators: products, installations and their credentials, categories, departments, operators and customer accounts.
- Ticket workflow with history; resolved tickets close automatically after seven days without activity. Requires a queue worker and the scheduler.

### Changed

- **BREAKING** The application uses MySQL instead of SQLite: update the `DB_*` values in your `.env` from `.env.example`.
