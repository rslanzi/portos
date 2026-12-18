# ADR-0003: Filament per il back office, Sanctum per le installazioni

- Status: Proposed
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Workspaces, Applications

## Context

Servono un back office con login operatore e credenziali server-to-server con scope, scadenza e revoca.

## Decision

Useremo Filament 5 (con Livewire 4) per il back office e Sanctum 4 per le credenziali. Il principal dei token è `Installation`, non `User`. Sanctum non usa guard di sessione (`sanctum.guard` vuoto). La revoca imposta `expires_at` nel passato, senza cancellare il record. La tabella `personal_access_tokens` svolge il ruolo di `api_credentials` del piano.

## Alternatives considered

- **Back office scritto a mano**: più codice per CRUD, filtri e login.
- **Passport / OAuth**: flussi non necessari tra server propri.
- **Tabella `api_credentials` dedicata**: duplica ciò che Sanctum già fa.

## Consequences

- Positive: meno codice di sicurezza da mantenere.
- Negative: dipendiamo dai cicli di aggiornamento di Filament; la data di revoca non è distinta da quella di scadenza.
- Follow-ups: MFA e audit di emissione e revoca prima della produzione.
