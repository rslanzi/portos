# Project Contexts

Support Desk: help desk centralizzato (Hub) per più SaaS Laravel, integrati tramite il package `support-sdk` via API server-to-server. Specifica: `docs/piano-support-desk-laravel.md`. Mappa completa: `docs/architecture.md`. Questo repository contiene l'Hub; l'SDK non è un modulo dell'applicazione.

## Bounded contexts

Pianificati ([ADR-0001](docs/adr/0001-mappa-dei-bounded-context.md)): creare una cartella solo quando serve, dopo conferma dell'utente.

| Context | Owns | Talks to |
| --- | --- | --- |
| `Workspaces` | workspace, membri e ruoli, reparti | - |
| `Applications` | prodotti, installazioni, credenziali API, categorie, accessi per prodotto | `Workspaces` |
| `Customers` | account cliente, identità esterne | `Applications` |
| `Tickets` | ticket, messaggi, allegati, eventi, letture, idempotenza, workflow | `Workspaces`, `Applications`, `Customers` |
| `Notifications` | email e avvisi interni | eventi di `Tickets`; destinatari da `Workspaces`, `Customers` |
| `Audit` | registro di accessi sensibili, revoche, azioni amministrative | nessuno (chiamato da tutti; `AuditScopeContract` implementato da `Workspaces`) |

P1/P2, da non implementare ora: `KnowledgeBase`, `Feedback`, `Sla`, `Integrations`, `Ai`. Reporting = Query nei moduli proprietari, non un context.

## Glossary

- **Hub**: questa applicazione. **SDK**: package `support-sdk` installato nei SaaS.
- **Workspace**: organizzazione che eroga l'assistenza. Non è l'azienda cliente del SaaS.
- **Application**: prodotto SaaS registrato in un workspace.
- **Installation**: istanza/ambiente di un prodotto, con credenziali proprie.
- **Customer account**: perimetro cliente di un'installazione (tenant esterno, o account tecnico se il SaaS non è multi-tenant).
- **External identity**: utente del SaaS, identificato da ID stabili (stringhe opache), mai dall'email.
- **Requester**: external identity che apre il ticket. **Agent**: operatore interno (`App\Models\User`).
- **Department**: coda di lavoro. **Category**: classificazione per prodotto; distinta dal reparto.
- **Reference**: codice leggibile del ticket (`SD-000123`), unico per workspace.
- **Internal note**: messaggio visibile solo agli operatori.

## Project-specific rules

### Isolamento e identità

- Workspace, application e installation derivano solo dalla credenziale API, mai da parametri della richiesta.
- Il contesto utente/tenant arriva dal backend del SaaS; l'Hub verifica binding e scope a ogni richiesta.
- Ogni query, conteggio, ricerca, export, download e job è filtrato per scope. Risorsa fuori scope: `404`.
- Visibilità ticket predefinita: privata al richiedente. La condivisione tenant è esplicita.
- Note interne e loro allegati non escono mai verso il cliente (API, email, badge, export).
- Test obbligatori di accesso incrociato: workspace, installazione, tenant, richiedente.

### Dati e workflow

- ID pubblici ULID; timestamp UTC; ID ed email ripetuti tra installazioni non indicano la stessa persona.
- `account_key` sempre valorizzato; la chiave sentinella non collide con tenant reali.
- Transizioni di stato solo in `Tickets/StateMachines`: `new`, `assigned`, `in_progress`, `waiting_customer`, `waiting_internal`, `resolved`, `closed` (terminale).
- Priorità: `low`, `normal` (default), `high`, `urgent`; la imposta solo un operatore o una regola.
- Impatto (`impact`): `low`, `medium`, `high`, facoltativo, indicato dal cliente; non modifica la priorità.
- Chiusura di un `resolved`: manuale dall'operatore, o automatica dopo 7 giorni senza nuove azioni.
- Riapertura solo esplicita: una risposta non riapre un `resolved`; su `resolved` e `closed` è rifiutata (`409`).
- Creazione ticket e messaggi: header `Idempotency-Key`; stessa chiave con payload diverso = `409`.
- Allegati: disco privato, max 5 file da 10 MiB, PDF/PNG/JPEG/TXT, upload temporanei a scadenza.
- Nessuna cancellazione distruttiva dei ticket nell'uso ordinario.

### Database

- MySQL 8.4, in sviluppo, test e produzione.

### API

- Solo `/api/v1`, server-to-server; il back office usa sessioni e gli stessi Actions/Queries.
- Contratto in `docs/openapi.yaml`, da aggiornare con ogni modifica agli endpoint.
- Contesto utente negli header `X-Support-*`; identità sincronizzata con `PUT /identity` ([ADR-0004](docs/adr/0004-contratto-api-widget.md)).
- Errori: `code`, `message`, `errors`, `request_id`. Paginazione: `page`, `per_page` (max 100).
- Ogni lettura cliente passa da `Tickets/Queries/CustomerTickets`.
- Test HTTP: `mutates()`, non `covers()` (limiterebbe la coverage).

### Lingua

- Codice, API, tabelle e identificatori in inglese. Documentazione in italiano.
- UI in italiano: stringhe sorgente inglesi in `__()`, traduzioni in `lang/it.json`.

### Ambito

- Prima l'MVP (P0): verticale funzionante, niente mockup o CRUD scollegati. P1/P2 solo su richiesta.
- Back office in Filament (`/admin`), credenziali con Sanctum ([ADR-0003](docs/adr/0003-filament-e-sanctum.md)).
- Filament con `strictAuthorization()`: ogni policy dichiara tutte le ability usate; ogni resource filtra con la Query del proprio modulo.
- Solo dati fittizi in seed, test e demo.
