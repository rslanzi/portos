# ADR-0006: Notifiche a eventi, audit trasversale, secondo fattore e scansione allegati

- Status: Proposed
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Notifications, Audit, Tickets, Workspaces

## Context

La fase 5 richiede email, registro delle azioni sensibili, MFA e controllo anti-malware prima che il sistema vada in produzione.

## Decision

- `Tickets` pubblica eventi di dominio dopo il commit (`TicketOpened`, `CustomerReplied`, `AgentReplied` solo per risposte pubbliche, `TicketAssigned`). `Notifications` li ascolta in coda e registra una consegna unica per evento e destinatario; accesso e indirizzo sono verificati all'invio. Le email non contengono oggetto, messaggi né allegati.
- `Audit` è chiamato direttamente dagli altri moduli, nella loro transazione, e non dipende da nessuno di loro. Chi può leggerlo è definito dal contratto `AuditScopeContract`, implementato da `Workspaces`. Le voci non si modificano né si cancellano dall'applicazione.
- MFA con app authenticator di Filament, obbligatorio in produzione. Il pannello lo dichiara sempre obbligatorio e il middleware `EnsureOperatorHasSecondFactor` legge la configurazione a ogni richiesta.
- Scansione dietro `AttachmentScannerContract`: `ClamAvScanner` (servizio `clamav`) o, senza configurazione, nessun verdetto. Un file senza verdetto resta non scaricabile in produzione.

## Alternatives considered

- **Email inviate dalle Action di `Tickets`**: meno classi, ma accoppia il workflow alla consegna.
- **Audit via eventi**: scritto fuori transazione, può perdere voci.
- **Trigger MySQL per l'immutabilità**: richiede privilegi aggiuntivi sul database.
- **Scanner esterno**: invierebbe file dei clienti a terzi.

## Consequences

- Positive: notifiche disaccoppiate e senza duplicati; registro nella stessa transazione dell'azione.
- Negative: servono worker e scheduler sempre attivi; ClamAV richiede 1-2 GB di RAM. L'immutabilità dell'audit vale per l'applicazione, non per chi ha accesso al database.
- Follow-ups: decidere la conservazione di audit e consegne.
