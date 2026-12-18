# Architettura

Support Desk è un help desk centralizzato per più prodotti SaaS: un monolite Laravel modulare (l'**Hub**, questo repository), con database proprio, API REST versionate, back office per gli operatori e worker per i processi asincroni. I SaaS vi accedono tramite il package Composer `support-sdk`, mai dal database. Specifica completa: [piano di sviluppo](piano-support-desk-laravel.md).

> **Stato:** implementate le fasi 1-5 (`Workspaces`, `Applications`, `Customers`, `Tickets`, `Notifications`, `Audit`, back office e `support-sdk`); non ancora rilasciato; il resto è pianificato. Vedi [stato di avanzamento](../IMPLEMENTATION_STATUS.md). Le motivazioni sono negli [ADR](adr/README.md).

## Contesto di sistema

```mermaid
flowchart LR
    U[Utente nel SaaS] --> W["Widget (support-sdk)"]
    W --> S[Backend del SaaS]
    S -->|"HTTPS, API v1"| H[Hub]
    O[Operatore] --> B[Back office]
    B --> H
    H --> D[(MySQL 8.4)]
    H --> F[Storage privato]
    H --> Q[Queue]
```

Il browser non parla mai direttamente con l'Hub. Il backend del SaaS è il confine fiduciario per l'identità esterna: la ricava dall'utente autenticato e dal tenant autorizzato. Se l'Hub non è raggiungibile, il SaaS continua a funzionare.

## Moduli

| Modulo | Possiede | Tabelle principali | Fase |
| --- | --- | --- | --- |
| [`Workspaces`](../app/Domain/Workspaces/README.md) | organizzazioni di assistenza, membri, ruoli, reparti | `workspaces`, `workspace_users`, `departments`, `department_users` | P0 |
| [`Applications`](../app/Domain/Applications/README.md) | prodotti, installazioni, credenziali, categorie, accessi per prodotto | `applications`, `installations`, `personal_access_tokens`, `categories`, `application_departments`, `application_users` | P0 |
| [`Customers`](../app/Domain/Customers/README.md) | perimetri cliente e identità esterne | `customer_accounts`, `external_identities` | P0 |
| [`Tickets`](../app/Domain/Tickets/README.md) | ciclo di vita del ticket, conversazione, allegati, storico | `tickets`, `ticket_messages`, `attachments`, `ticket_events`, `ticket_read_receipts`, `ticket_sequences`, `idempotency_keys` | P0 |
| `Notifications` | email e avvisi agli interessati | `notifications` | P0 |
| `Audit` | registro di accessi sensibili, revoche e azioni amministrative | `audit_logs` | P0 |
| `KnowledgeBase` | articoli per prodotto, versione e lingua | `knowledge_articles` | P1 |
| `Feedback` | feature, voti, roadmap, changelog di prodotto | `features`, `feature_votes`, `feature_tickets` | P1 |
| `Sla` | policy, calendari, scadenze, violazioni | `sla_policies`, `sla_instances` | P1 |
| `Integrations` | webhook, issue esterne, email in ingresso | `webhook_endpoints`, `webhook_deliveries`, `integration_links` | P1/P2 |
| `Ai` | suggerimenti e ricerca assistita, opt-in | da definire | P2 |

`App\Models\User` è l'operatore; la sua appartenenza a un workspace è in `Workspaces`.

## Comunicazione tra moduli

Le frecce vanno dal modulo che dipende a quello da cui dipende. `Audit` è omesso: ogni modulo lo chiama direttamente, nella stessa transazione, e non dipende da nessuno.

```mermaid
flowchart LR
    Applications --> Workspaces
    Customers --> Applications
    Tickets --> Workspaces
    Tickets --> Applications
    Tickets --> Customers
    Notifications -- "eventi di Tickets (da definire)" --> Tickets
    Notifications -- "destinatari" --> Workspaces
    Notifications -- "destinatari" --> Customers
```

- Letture tra moduli: tramite le Query (e le relazioni Eloquent) del modulo proprietario, nel verso delle frecce.
- Scritture: mai in un altro modulo; si reagisce ai suoi eventi, emessi dopo il commit.
- Contratti: nessuno all'avvio. Si introducono quando serve invertire una dipendenza.
- Creazione ticket, primo messaggio ed evento di storico: un'unica transazione in `Tickets`.
- `tickets.impact` (`low`, `medium`, `high`, nullable) lo indica il cliente; `priority` resta all'operatore.
- Un `resolved` passa a `closed` per mano dell'operatore o dopo 7 giorni senza nuove azioni. Prima di allora il cliente può riaprirlo, solo con la richiesta esplicita; rispondere non basta.
- Le note interne non generano eventi che raggiungono il cliente.

## Superfici di ingresso

| Superficie | Autenticazione | Codice |
| --- | --- | --- |
| API widget `/api/v1` | credenziale di installazione + contesto utente | `app/Domain/{Context}/Http`, `Routes/api.php` |
| Back office | sessione operatore, MFA prima della produzione | `app/Filament/.../{Context}` (Filament, pannello `/admin`) |

Endpoint e regole del contratto: sezione 6 del piano; lo schema formale è in [openapi.yaml](openapi.yaml).

## Autorizzazione e isolamento

```
Workspace → Application → Installation → Customer account → External identity
```

- L'API ricava workspace, applicazione e installazione dalla credenziale.
- L'accesso del cliente è limitato ai propri ticket; la vista di tenant richiede un permesso esplicito trasmesso dal SaaS.
- L'accesso dell'operatore è limitato a workspace, prodotti e reparti assegnati.
- Le policy stanno nel modulo del modello; le Query applicano lo scope anche a elenchi, conteggi e ricerche.

## Shared kernel

`app/Domain/Shared`, solo ciò che usano più moduli:

- eccezione di dominio di base (con status e codice per l'API);
- DTO immutabile con lo scope della richiesta (workspace, applicazione, installazione).

Stati, priorità e tipi di autore appartengono a `Tickets`. Il formato degli errori API è in `app/Http/ApiErrorRenderer`, registrato in `bootstrap/app.php`.

## Processi asincroni

Queue su database e polling controllato nell'MVP: notifiche, scansione allegati, chiusura automatica (scheduler), pulizia degli upload scaduti e delle chiavi di idempotenza. I job sono idempotenti e partono dopo il commit. Redis e realtime solo se le misure lo richiedono.

## Servizi esterni

| Servizio | Usato da | Dietro contratto |
| --- | --- | --- |
| Provider email | `Notifications` | Mail/Notification di Laravel |
| Object storage compatibile S3 (locale in sviluppo) | `Tickets` | filesystem di Laravel |
| Scanner anti-malware (non ancora integrato) | `Tickets` | da definire |
| Tracker issue, Sentry (P1/P2) | `Integrations` | da definire |
| Provider AI (P2) | `Ai` | da definire |

## support-sdk

Package Composer `rslanzi/saas-support-sdk`, in un repository separato ([ADR-0005](adr/0005-support-sdk-repository-separato.md)): client HTTP, resolver di utente e tenant, componenti Blade/Livewire, configurazione e test. Non ha un database dei ticket e non espone il token al browser. Il legame con l'Hub è il solo contratto API v1.

## Decisioni aperte

| Tema | Stato attuale |
| --- | --- |
| Distribuzione dell'SDK | repository Git privato o registro Composer |
| Infrastruttura | hosting, storage, provider email, scanner |
| Policy di prodotto | conservazione dati, regole di assegnazione, visibilità di tenant |

Elenco completo: sezione 13 del piano.
