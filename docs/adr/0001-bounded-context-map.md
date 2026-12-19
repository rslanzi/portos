# ADR-0001: Bounded context map

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Workspaces, Applications, Customers, Tickets, Notifications, Audit

## Context

The development plan lists thirteen functional areas and a folder structure with HTTP, policies and jobs at application level. The project instead uses modules in `app/Domain/{Context}` that also own delivery, persistence and policies. The MVP requires writing ticket, first message and event in the same transaction.

## Decision

We will organise the MVP in six modules: `Workspaces`, `Applications`, `Customers`, `Tickets`, `Notifications`, `Audit`, with the dependencies described in [architecture.md](../architecture.md). Conversations, attachments and history live in `Tickets`; departments in `Workspaces`; categories in `Applications`. Where the plan proposes a different structure, the project's modular conventions apply. `Audit` may be called directly by every module and depends on nobody. The API scope does not reveal other people's resources: it answers `404`.

## Alternatives considered

- **One module per area of the plan**: boundaries without their own invariants and transactions split across modules.
- **`Conversations` separate from `Tickets`**: states and replies change together.
- **A single `Identity` module**: mixes internal operators and customer identities, which have different trust and permissions.

## Consequences

- Positive: fewer contracts between modules, local transactions, readable customer/operator isolation.
- Negative: `Tickets` is the largest module; if attachments or conversations gain rules of their own it will have to be split.
- Follow-ups: architecture rules on dependencies as modules are created; a README per module.
