# ADR-0008: Time zone and date format per workspace

- Status: Proposed
- Date: 2026-12-19
- Deciders: Riccardo Slanzi
- Context(s): Workspaces

## Context

Time zone came from the environment and the date format was fixed in code. Both must be changeable from the application.

## Decision

Each workspace stores them in the existing `workspaces.settings` column; its administrators edit them in the Settings page. The installation defaults are `APP_DISPLAY_TIMEZONE` and day/month/year. An operator of several workspaces sees dates as set by the first one they joined.

## Alternatives considered

- **One global settings table**: there is no platform administrator, so any workspace administrator would change the others' settings.
- **Per-operator preference**: more flexible, not asked for yet.

## Consequences

- Positive: no migration; isolation between workspaces is kept.
- Negative: dates on a second workspace's records follow the first workspace.
- Follow-ups: per-operator preference, together with the language, if needed.
