# ADR-0005: support-sdk in a separate repository

- Status: Proposed
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): no Hub module; API v1 contract

## Context

SaaS products must install widget and client through Composer, with dependencies and releases independent from the Hub.

## Decision

The `rslanzi/saas-support-sdk` package lives in a separate repository (next to the Hub), supports Laravel 13 and Livewire 4, and shares no code with the Hub. The only tie is the `docs/openapi.yaml` contract. It has no database: the SaaS acts as a server-side proxy. Test hosts are simulated in the package tests with Testbench.

## Alternatives considered

- **`packages/` inside the Hub**: atomic changes, but intertwined dependencies and CI and harder publishing.
- **Two demo applications**: full visual check, but two projects to maintain.

## Consequences

- Positive: independent releases and versions, no code coupling.
- Negative: the contract can drift; package tests use a fake Hub. The check against the real Hub was done by hand on 2026-12-18 and is not automated.
- Follow-ups: automated contract test; version matrix in CI.
