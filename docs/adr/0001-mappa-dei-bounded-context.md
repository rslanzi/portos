# ADR-0001: Mappa dei bounded context

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Workspaces, Applications, Customers, Tickets, Notifications, Audit

## Context

Il piano di sviluppo elenca tredici aree funzionali e una struttura di cartelle con HTTP, policy e job a livello applicazione. Il progetto adotta invece moduli in `app/Domain/{Context}` che possiedono anche delivery, persistenza e policy. L'MVP richiede di scrivere ticket, primo messaggio ed evento nella stessa transazione.

## Decision

Organizzeremo l'MVP in sei moduli: `Workspaces`, `Applications`, `Customers`, `Tickets`, `Notifications`, `Audit`, con le dipendenze descritte in [architecture.md](../architecture.md). Conversazioni, allegati e storico stanno in `Tickets`; reparti in `Workspaces`; categorie in `Applications`. Dove il piano propone una struttura diversa, valgono le convenzioni modulari del progetto. `Audit` può essere chiamato direttamente da ogni modulo e non dipende da nessuno. Lo scope API non rivela risorse altrui: risponde `404`.

## Alternatives considered

- **Un modulo per ogni area del piano**: confini senza invarianti propri e transazioni divise tra moduli.
- **`Conversations` separato da `Tickets`**: stati e risposte cambiano insieme.
- **Un unico modulo `Identity`**: mescola operatori interni e identità dei clienti, che hanno fiducia e permessi diversi.

## Consequences

- Positive: meno contratti tra moduli, transazioni locali, isolamento clienti/operatori leggibile.
- Negative: `Tickets` è il modulo più grande; se allegati o conversazioni acquisiscono regole autonome andrà diviso.
- Follow-ups: regole di architettura sulle dipendenze alla creazione dei moduli; README per modulo.
