# Audit

Registro in sola aggiunta: accessi, operatori, credenziali, configurazione, clienti, download degli operatori, file infetti.

- Entry point: `RecordAuditAction`, chiamata dagli altri moduli nella loro transazione.
- Contiene solo identificativi e valori di enum, mai nomi, indirizzi o contenuti.
- Contratto richiesto: `AuditScopeContract` (quali workspace può leggere un utente), implementato da `Workspaces`.
- Non dipende da nessun altro modulo.
- Back office: `AuditEntryResource`, sola lettura, amministratori del workspace.

Decisione: [ADR-0006](../../../docs/adr/0006-notifiche-audit-e-scansione.md).
