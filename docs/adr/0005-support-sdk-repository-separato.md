# ADR-0005: support-sdk in un repository separato

- Status: Proposed
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): nessun modulo dell'Hub; contratto API v1

## Context

I SaaS devono installare widget e client via Composer, con dipendenze e rilasci indipendenti dall'Hub.

## Decision

Il package `rslanzi/saas-support-sdk` vive in un repository separato (cartella `support-sdk` accanto all'Hub), supporta Laravel 13 e Livewire 4, e non condivide codice con l'Hub. L'unico legame è il contratto `docs/openapi.yaml`. Non ha database: il SaaS fa da proxy server-side. Gli host di prova sono simulati nei test del package con Testbench.

## Alternatives considered

- **`packages/` dentro l'Hub**: modifiche atomiche, ma dipendenze e CI intrecciate e pubblicazione più complessa.
- **Due applicazioni demo**: prova visiva completa, ma due progetti da mantenere.

## Consequences

- Positive: rilascio e versioni indipendenti, nessun accoppiamento sul codice.
- Negative: il contratto può divergere; i test del package usano un Hub finto. La verifica contro l'Hub reale è stata fatta a mano il 2026-12-18, non è automatica.
- Follow-ups: test di contratto automatico; matrice di versioni in CI.
