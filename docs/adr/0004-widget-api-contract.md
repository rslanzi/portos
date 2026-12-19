# ADR-0004: Widget API contract

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Customers, Tickets

## Context

The plan asks to define how the SaaS backend passes the user context, how duplicates are avoided and how attachments not yet scanned are handled.

## Decision

- We will use the `X-Support-User-Id`, `X-Support-Tenant-Id` and `X-Support-Tenant-View` headers on every call. The profile is synced with `PUT /identity`; other calls require a synced user (`409`).
- Ticket creation and replies require `Idempotency-Key`: a row with a unique constraint in the same transaction as the work, valid for 24 hours.
- An upload is an attachment without a message, bound to whoever uploaded it.
- Without a scanner attachments stay `pending`: downloadable outside production, blocked in production.
- Tenant sharing is enabled per product (`config.tenant_sharing`) and chosen per ticket; the company contact only reads.

## Alternatives considered

- **Profile in the headers**: personal data on every request and encoding problems.
- **Per-user tokens**: the Hub would have to manage sessions that the plan leaves to the SaaS.
- **Separate uploads table**: duplicates attachments.

## Consequences

- Positive: GET and POST use the same context; the SDK stays simple.
- Negative: the SDK must sync the user before using it; production needs a scanner before the pilot.
- Follow-ups: anti-malware scanner and notifications (phase 5).
