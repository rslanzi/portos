# ADR-0002: MySQL come unico database

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): tutti

## Context

Il piano ammette PostgreSQL o MySQL e chiede di testare sul motore scelto. `compose.yaml` avvia MySQL, `.env.example` indicava SQLite.

## Decision

Useremo MySQL 8.4 in sviluppo, test e produzione. Non manteniamo compatibilità con altri motori.

## Alternatives considered

- **PostgreSQL**: ammesso dal piano, non previsto dall'ambiente Sail esistente.
- **SQLite per i test**: locking e vincoli diversi dalla produzione.

## Consequences

- Positive: i test verificano vincoli, concorrenza e idempotenza reali.
- Negative: i test richiedono il container MySQL.
