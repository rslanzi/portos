# Stato di avanzamento

Ultimo aggiornamento: 2026-12-18.

## Completato

- Fase 1, fondazioni: moduli `Workspaces`, `Applications`, `Customers`; migrazioni, modelli, factory, policy, seed demo; login operatore; credenziali delle installazioni.

## Limiti noti

- Nessun endpoint API e nessuna schermata di gestione: le credenziali si emettono solo da codice.
- MFA, rate limit dedicati, audit e amministratore di piattaforma non implementati.
- La CI non ha un servizio MySQL e fallirà finché non viene aggiornata (`.github/workflows/ci.yml`).
- Login provato con test automatici, non da browser.

## Prossimi passi

- Fase 2: API v1, ticket, messaggi, allegati, state machine, idempotenza (modulo `Tickets`).

## Decisioni

Vedi [docs/adr](docs/adr/README.md). ADR-0003 in attesa di accettazione.
