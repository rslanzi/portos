# ADR-0004: Contratto dell'API per il widget

- Status: Proposed
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Customers, Tickets

## Context

Il piano chiede di definire come il backend del SaaS trasmette il contesto utente, come si evitano i duplicati e come si trattano gli allegati non ancora scansionati.

## Decision

- Useremo header `X-Support-User-Id`, `X-Support-Tenant-Id`, `X-Support-Tenant-View` su ogni chiamata. Il profilo si sincronizza con `PUT /identity`; le altre chiamate richiedono un utente sincronizzato (`409`).
- Creazione ticket e risposte richiedono `Idempotency-Key`: riga con vincolo unico nella stessa transazione del lavoro, valida 24 ore.
- Un upload è un allegato senza messaggio, legato a chi l'ha caricato.
- Senza scanner gli allegati restano `pending`: scaricabili fuori produzione, bloccati in produzione.
- La condivisione di tenant si abilita per prodotto (`config.tenant_sharing`) e si sceglie per ticket; il referente legge soltanto.

## Alternatives considered

- **Profilo negli header**: dati personali su ogni richiesta e problemi di codifica.
- **Token per utente**: l'Hub dovrebbe gestire sessioni che il piano lascia al SaaS.
- **Tabella upload separata**: duplica gli allegati.

## Consequences

- Positive: GET e POST usano lo stesso contesto; l'SDK resta semplice.
- Negative: l'SDK deve sincronizzare l'utente prima di usarlo; in produzione serve uno scanner prima del pilota.
- Follow-ups: scanner anti-malware e notifiche (fase 5).
