# ADR-0007: Portos as open source

- Status: Proposed
- Date: 2026-12-19
- Deciders: Riccardo Slanzi
- Context(s): whole project; support-sdk

## Context

The product, named Portos, is to become open source with the goal of building a community.

## Decision

The Hub is distributed under AGPL-3.0-or-later, `support-sdk` under MIT. All documentation is written in English. The interface stays translatable, with Italian translations in `lang/it.json`.

## Alternatives considered

- **MIT everywhere**: wider adoption, but anyone could offer a closed version of the Hub as a service.
- **English only for public-facing files, Italian elsewhere**: less work, but keeps contributors out of the decisions.

## Consequences

- Positive: changes offered as a service stay open; the SDK integrates into any SaaS without constraints.
- Negative: AGPL puts off some companies; changing licence after external contributions needs their consent.
- Follow-ups: check the "Portos" trademark; clean the git history; secret scan; green CI.
