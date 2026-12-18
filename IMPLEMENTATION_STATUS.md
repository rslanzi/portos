# Stato di avanzamento

Ultimo aggiornamento: 2026-12-18.

## Completato

- Fase 1, fondazioni: workspace, prodotti, installazioni, clienti, ruoli, credenziali, seed, login operatore.
- Fase 2, ticket end-to-end lato server: API v1, workflow, messaggi, eventi, idempotenza, allegati, chiusura automatica, policy operatore.

## Limiti noti

- Nessuna interfaccia per gli operatori: le azioni di risposta, stato, priorità e assegnazione si usano solo da codice.
- Nessuna notifica (email o interna) e nessun evento di dominio.
- Nessuno scanner allegati: in produzione i download sono bloccati.
- Gli operatori non possono ancora allegare file.
- MFA, audit, amministratore di piattaforma non implementati.
- Concorrenza (numerazione, idempotenza) protetta da lock e vincoli, ma non provata con richieste parallele.
- Nessuna prova con un client HTTP esterno: solo test automatici.
- La CI non ha un servizio MySQL e fallirà finché non viene aggiornata (`.github/workflows/ci.yml`).
- Mutation score di poco sopra il minimo (70%).

## Prossimi passi

- Fase 3: back office in Filament (inbox, dettaglio, note, assegnazioni, configurazione, emissione credenziali).

## Decisioni

Vedi [docs/adr](docs/adr/README.md). ADR-0003 e ADR-0004 in attesa di accettazione.
