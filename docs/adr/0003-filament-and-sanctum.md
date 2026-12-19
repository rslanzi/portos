# ADR-0003: Filament for the back office, Sanctum for installations

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Workspaces, Applications

## Context

We need a back office with operator sign-in and server-to-server credentials with scopes, expiry and revocation.

## Decision

We will use Filament 5 (with Livewire 4) for the back office and Sanctum 4 for the credentials. The token principal is `Installation`, not `User`. Sanctum uses no session guard (`sanctum.guard` empty). Revocation sets `expires_at` in the past, without deleting the record. The `personal_access_tokens` table plays the role of the plan's `api_credentials`.

## Alternatives considered

- **Hand-written back office**: more code for CRUD, filters and sign-in.
- **Passport / OAuth**: flows not needed between our own servers.
- **Dedicated `api_credentials` table**: duplicates what Sanctum already does.

## Consequences

- Positive: less security code to maintain.
- Negative: we depend on Filament's upgrade cycles; the revocation date is not distinct from the expiry date.
- Follow-ups: MFA and audit of issue and revocation before production.
