# ADR-0002: MySQL as the only database

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): all

## Context

The plan allows PostgreSQL or MySQL and asks to test on the chosen engine. `compose.yaml` starts MySQL, `.env.example` pointed to SQLite.

## Decision

We will use MySQL 8.4 in development, test and production. We do not keep compatibility with other engines.

## Alternatives considered

- **PostgreSQL**: allowed by the plan, not provided by the existing Sail environment.
- **SQLite for tests**: locking and constraints differ from production.

## Consequences

- Positive: tests verify real constraints, concurrency and idempotency.
- Negative: tests need the MySQL container.
