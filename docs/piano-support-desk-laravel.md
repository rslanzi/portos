# Support Desk — Piano di sviluppo e specifica per AI coding agent

**Versione:** 1.0 — proposta iniziale  
**Lingua:** italiano per l’interfaccia e la documentazione; inglese per il codice, le API, le tabelle e gli identificatori.  
**Nome di lavoro:** Support Desk (da sostituire con il nome commerciale definitivo).

## 0. Istruzioni per l'AI che riceve questo documento

Agisci come senior Laravel engineer e software architect. Il tuo compito è progettare e implementare una piattaforma di assistenza centralizzata, con un package riutilizzabile per integrare i software esistenti. Usa questo file come specifica di prodotto e piano di lavoro, non come semplice suggerimento.

1. Prima di scrivere codice, ispeziona il repository, eventuali file AGENTS.md, README, composer.json, lockfile, configurazione, test, convenzioni e versioni effettive di PHP, Laravel e Livewire. Non modificare progetti esistenti senza aver compreso la loro struttura.
2. Se il repository è vuoto, proponi uno scaffold coerente con le versioni stabili e compatibili verificate nella documentazione ufficiale; non imporre aggiornamenti ai software clienti. Se una decisione non è reversibile o richiede credenziali/servizi esterni, documentala e chiedi conferma.
3. Trasforma le fasi in attività verificabili e implementale in ordine. Completa una verticale funzionante prima di passare alle funzioni avanzate. Non realizzare soltanto mockup o CRUD scollegati.
4. Applica KISS, SOLID dove utile e convenzioni Laravel. Evita microservizi, dipendenze superflue e astrazioni premature. Mantieni separati dominio, interfaccia e integrazioni.
5. Per ogni fase crea migrazioni, modelli, policy, validazione, servizi/action, UI, test e documentazione dove necessari. Non lasciare TODO critici o finte implementazioni nel codice consegnato.
6. Scrivi test automatici, esegui le suite e il formatter configurato; correggi le regressioni. Riporta comandi eseguiti, esiti reali, limitazioni e file modificati. Non dichiarare test superati se non sono stati eseguiti.
7. Mantieni aggiornati README, CHANGELOG, documentazione API, istruzioni di installazione del package e un file di avanzamento (es. IMPLEMENTATION_STATUS.md) con completati, blocchi, prossimi passi e decisioni.
8. Non implementare automaticamente ogni futura integrazione. Le funzionalità P1/P2 vanno pianificate e attivate in seguito; sono previste nel progetto, ma non devono ostacolare l'MVP.
9. Non inserire segreti nei repository, non utilizzare dati reali di clienti per demo o test, non eseguire operazioni distruttive o deploy di produzione senza autorizzazione.
10. Alla prima esecuzione consegna: inventario tecnico, decisioni/assunzioni, struttura proposta, piano per le fasi, poi avvia la fase 1 se il contesto lo consente. Se devi fermarti, indica esattamente il punto da cui riprendere.

## 1. Contesto e obiettivi

Il committente possiede diversi software SaaS sviluppati con Laravel, Blade e Livewire. Alcuni sono multi-tenant, altri no. Gli utenti devono aprire e consultare richieste di assistenza dall'interno dei rispettivi software, senza una seconda autenticazione. Il team di assistenza deve lavorare in un'unica piattaforma indipendente.

Obiettivi:
- Un solo Help Desk per tutti i prodotti, clienti e installazioni.
- Esperienza nativa nel SaaS, con un widget integrabile tramite Composer.
- Assistenza tecnica, bug, richieste evolutive, richieste commerciali, fatturazione, formazione e altre categorie configurabili.
- Storico, messaggi bidirezionali, allegati, notifiche e tracciabilità.
- Possibilità futura di commercializzare l'Help Desk ad altre software house.
- Roadmap e feedback prodotto, documentazione, automazioni, SLA e AI in fasi successive.

Non-obiettivi per MVP: chat sincrona, migrazione di ticket preesistenti, sostituzione di CRM/ERP, billing della piattaforma Help Desk, risposta automatica AI, marketplace, integrazioni con ogni servizio esterno.

## 2. Architettura e progetti

Due progetti versionati separatamente (o sviluppati inizialmente in un monorepo con confini chiari e pubblicazione separata del package):

- **support-desk:** applicazione Laravel indipendente, database proprio, API REST versionate, back office operatori, worker per email/notifiche.
- **support-sdk:** package Composer privato installato in ciascun SaaS. Contiene client HTTP, configurazione, resolver di identità, componenti Blade/Livewire, template e test.
- **SaaS esistenti:** mantengono autenticazione, database, autorizzazioni e tenancy propri. Non accedono direttamente al database dell'Help Desk.

```mermaid
flowchart LR
  U[Utente nel SaaS] --> W[Widget Blade e Livewire]
  W --> S[Backend SaaS + Support SDK]
  S -->|HTTPS API v1| H[Laravel Support Desk]
  O[Operatore] --> B[Back office]
  B --> H
  H --> D[(Database centralizzato)]
  H --> F[Storage privato allegati]
  H --> Q[Queue e notifiche]
```

### Stack proposto
- Laravel + PHP, in versioni compatibili con l'ambiente verificato.
- Blade/Livewire per SDK; Alpine.js solo se necessario, senza duplicare le dipendenze esistenti.
- Filament per il back office, se compatibile con le versioni scelte; pagine personalizzate per inbox e conversazioni.
- MySQL 8.4: unico motore supportato e testato.
- Laravel Sanctum o meccanismo equivalente verificato per credenziali server-to-server, con scope, rotazione e revoca.
- Database queue e polling controllato in MVP; Redis/Horizon, realtime/Reverb solo se necessario.
- Filesystem Laravel con storage privato locale in sviluppo e object storage compatibile S3 in produzione.
- Pest o PHPUnit secondo il progetto, formatter coerente con il repository.

### Confini dei moduli
Identity & Tenancy; Applications & Installations; Tickets; Conversations & Attachments; Teams & Routing; Notifications; Audit; Knowledge Base; Product Feedback; SLA; Reporting; Integrations; AI. Realizzare inizialmente un monolite modulare e processi asincroni, non servizi distribuiti.

Esempio organizzativo (adattare allo stile del repository):
```text
support-desk/
  app/
    Domain/
      Identity/
      Applications/
      Tickets/
      Notifications/
      Feedback/
    Http/Controllers/Api/V1/
    Http/Requests/
    Http/Resources/
    Policies/
    Filament/
    Jobs/
  database/migrations/
  tests/Feature/
  tests/Unit/
  docs/
support-sdk/
  src/
    SupportServiceProvider.php
    Contracts/
    Context/
    Http/
    Livewire/
  config/support.php
  resources/views/
  resources/lang/
  tests/
  composer.json
  README.md
```

## 3. Modello di tenancy, identità e permessi

Non confondere il proprietario dell'Help Desk con l'azienda cliente del SaaS.

- **Workspace:** organizzazione che gestisce l'assistenza (oggi il committente; domani altre software house). MVP: un workspace iniziale, ma isolamento modellato fin da subito.
- **Application:** prodotto SaaS registrato nel workspace.
- **Installation:** specifica istanza/ambiente del prodotto. Credenziale distinta per installazione. Separare produzione, staging e test.
- **Customer account:** perimetro cliente di un'installazione; nel software multi-tenant corrisponde al tenant esterno. Nei non multi-tenant usare un account tecnico per installazione o un account esplicitamente risolto, MA non estendere automaticamente la visibilità a tutti gli utenti.
- **External identity:** utente del SaaS. Identificarlo con chiavi stabili del sistema sorgente, non con email. Stesso ID o email in installazioni/tenant differenti non implica stessa persona.
- **Agent:** utente interno dell'Help Desk con appartenenza al workspace, ruolo e accesso ai prodotti/reparti assegnati.

L'identità cliente deve essere derivata sul backend del SaaS dall'utente autenticato e dal tenant effettivamente autorizzato; mai fidarsi degli ID inviati dal browser. Risolvere nuovamente il contesto a ogni azione Livewire. L'API Hub ricava workspace/app/installazione dalla credenziale, non da parametri liberamente selezionabili.

| Ruolo | Accesso |
|---|---|
| Cliente | Crea e consulta/riponde ai propri ticket |
| Referente aziendale | Opzionalmente consulta i ticket condivisi del proprio account/tenant, solo se assegnato tale permesso dal SaaS |
| Operatore | Ticket dei prodotti/reparti autorizzati; risposte, note, assegnazioni |
| Responsabile reparto | Tutti i ticket del reparto, report, escalation e assegnazioni |
| Amministratore workspace | Configurazioni, operatori, app, categorie, audit del proprio workspace |
| Amministratore piattaforma | Gestione tecnica dei workspace; accesso ai contenuti non implicito e da governare/auditare |

Default: visibilità privata al richiedente; la visibilità tenant è una scelta configurabile e mai abilitata automaticamente. Non fidarsi di attributi pubblici Livewire, email, ID o ruoli provenienti dal client. Applicare policy anche a filtri, conteggi, esportazioni, ricerche, allegati e job. Gestire la revoca dell'accesso, il cambio tenant e gli utenti disattivati.

## 4. Requisiti funzionali

Priorità: **P0 = MVP obbligatorio**, **P1 = versione successiva**, **P2 = evoluzioni**.

### 4.1 Widget SaaS (P0)
- Pulsante assistenza configurabile (posizione, colore, etichetta, logo opzionale); drawer o modale responsive, accessibile anche da tastiera.
- Home: nuova richiesta, richieste precedenti, badge risposte non lette; link guide quando disponibili.
- Apertura: categoria, oggetto, descrizione, allegati opzionali. Campi condizionali per categoria successivamente.
- Elenco filtrabile con ricerca semplice, stato, identificativo, ultimo aggiornamento e paginazione.
- Dettaglio: timeline dei messaggi pubblici, risposta, download autorizzato degli allegati, stato, eventuale riapertura.
- Stato di caricamento, errore esplicito, retry sicuro, doppio invio prevenuto. Mantenere il testo della bozza in caso di errore; non dichiarare l'invio riuscito senza conferma dal server.
- Identificazione automatica del prodotto, installazione, richiedente e tenant. Per il contesto diagnostico trasmettere soltanto campi autorizzati: route o modulo (senza query sensibili), versione app, eventuale correlation ID; browser e screenshot opzionali, evitando acquisizione automatica del contenuto delle pagine.
- L'Help Desk indisponibile non deve impedire il normale funzionamento del SaaS.

### 4.2 Inbox operatori (P0)
- Dashboard con nuovi, in corso, attese, risolti e non assegnati, limitata ai propri permessi.
- Inbox compatta con ricerca e filtri per prodotto, azienda, categoria, stato, priorità, assegnatario e reparto.
- Dettaglio ticket con conversazione, dati cliente, contesto, cronologia eventi, stato, priorità e assegnazione.
- Risposta pubblica con allegati; nota interna separata, chiaramente distinguibile.
- Possibilità di assegnare un ticket a reparto e operatore, trasferire tra reparti autorizzati, aggiornare stato e priorità.
- Gestione categorie e prodotti, ruoli e operatori, credenziali installazioni, storico audit.
- Notifiche email alle persone pertinenti: nuova richiesta, nuova risposta pubblica, assegnazione. Notifiche interne per risposte non lette.
- Azioni massive, tag, macro, viste salvate, template di risposta e rilevamento editing concorrente evoluto: P1.

### 4.3 Classificazione e workflow (P0)
Categorie configurabili per prodotto:
- technical_support (Assistenza tecnica)
- bug_report (Bug)
- feature_request (Nuova funzionalità)
- commercial (Commerciale)
- billing (Fatturazione/abbonamenti)
- training (Formazione)
- other (Altro)

Categoria e reparto sono distinti; regole iniziali assegnano alle code Supporto, Sviluppo, Product, Commerciale, Amministrazione o Customer Success. Fallback: inbox non assegnata. Priorità: low, normal (default), high, urgent. Il cliente può indicare l'impatto (`impact`: low, medium, high; facoltativo); solo operatori/regole autorizzati impostano la priorità operativa.

Stati:
```text
new -> assigned -> in_progress
in_progress -> waiting_customer | waiting_internal | resolved
waiting_customer / waiting_internal -> in_progress | resolved
resolved -> closed | in_progress (riapertura consentita)
closed -> terminale; eventuale nuova richiesta collegata
```
Consentire risoluzione diretta anche da new/assigned se appropriato; definire esplicitamente le transizioni in un servizio e testarle. Riassegnazione non deve reimpostare in modo silenzioso lo stato. Risposta cliente in waiting_customer => in_progress. Un risolto si riapre solo con richiesta esplicita, mai con una semplice risposta. Chiusura (P0): manuale dall'operatore, o automatica dopo 7 giorni senza nuove azioni. Evitare la cancellazione distruttiva dei ticket durante l'uso ordinario.

### 4.4 SLA e automazioni (P1)
- Policy per prodotto, categoria, priorità e, opzionalmente, piano cliente.
- Tempo prima risposta pubblica operatore e tempo risoluzione; note interne e risposte automatiche di ricezione non valgono come prima risposta.
- Calendario di lavoro, fuso orario, festività, pausa configurabile in waiting_customer; definire precisamente la semantica dei ticket riaperti e mantenere storico delle violazioni.
- Regole su eventi con assegnazione, priorità, tag, avvisi/escalation, senza loop; job idempotenti.
- Risposte predefinite, CSAT facoltativo e report.

### 4.5 Bug e Product Feedback (P1)
- Ticket bug collegabile a issue interna o esterna, con stato ticket separato dallo stato sviluppo.
- Più richieste/ticket possono essere collegati a una singola feature. Non unire automaticamente dati o conversazioni di clienti.
- Entità feature per prodotto, descrizione sanitizzata, interesse/voti distinti per identità autorizzata, stati proposed/evaluating/planned/in_development/released/declined.
- Roadmap privata di default; pubblicazione selettiva e visibilità configurabile per account/prodotto.
- Changelog e notifica rilascio agli interessati. Evitare di esporre nomi o ticket di altri clienti.

### 4.6 Knowledge base e integrazioni (P1/P2)
- Articoli per prodotto/versione/lingua, bozze, pubblicazione, ricerca e visibilità controllata.
- Webhooks con firma, tentativi e dead-letter/replay controllato; sincronizzazione issue GitHub/GitLab; riferimento Sentry.
- Email inbound/reply-to con correlazione sicura del ticket e verifica mittente, evitando affidamento al solo oggetto; definire gestione antispam, allegati e inoltri.
- Reporting, CSAT, esportazioni autorizzate e anonimizzate dove opportuno.

### 4.7 AI (P2)
- Suggerimento di categoria, priorità, tag, bozze di risposta e riassunti.
- Ricerca assistita nella knowledge base specifica del prodotto, con fonti; suggerimenti di ticket duplicati.
- Assistente prima dell'apertura di ticket, sempre con possibilità di rivolgersi a operatore.
- AI opt-in per workspace, supervisione umana prima di inviare risposte esterne o modificare stati/permessi, controllo costi, log tecnico senza contenuti sensibili non necessari.
- Recupero documenti e ticket rigorosamente filtrato per autorizzazioni prima di inviare contesto al modello. Trattare testi e allegati come dati non attendibili: prevenire prompt injection, accessi incrociati e azioni non autorizzate. Nessun segreto o dato eccedente al provider. L'AI non deve diventare requisito per aprire un ticket.

## 5. Modello dati proposto

Usare ID centrali non prevedibili per risorse API (es. ULID), foreign key, indici e vincoli coerenti con il motore scelto, timestamp UTC. I campi elencati sono il nucleo: completare in migrazioni e documentare scelte.

| Tabella | Campi/relazioni essenziali |
|---|---|
| workspaces | id, name, slug, settings, active |
| applications | id, workspace_id, name, slug, active, config |
| installations | id, application_id, external_key, environment, active |
| api_credentials | installation_id, token digest/gestione Sanctum, scopes, expires_at, revoked_at, last_used_at |
| customer_accounts | id, installation_id, external_tenant_id nullable, account_key non-null, name, active |
| external_identities | id, customer_account_id, external_user_id, name, email, active |
| users | operatori interni |
| workspace_users | workspace_id, user_id, role |
| departments | id, workspace_id, name |
| department_users | department_id, user_id |
| application_departments | application_id, department_id |
| application_users | application_id, user_id (se necessario per accessi granulari) |
| categories | id, application_id, key, label, default_department_id, active, sort_order |
| tickets | id, workspace_id, application_id, installation_id, customer_account_id, requester_id, category_id, department_id, assignee_id, reference, subject, state, impact, priority, visibility, diagnostic_context, first_response_at, resolved_at, closed_at, last_activity_at, timestamps |
| ticket_messages | id, ticket_id, author_kind, author_external_id nullable, author_agent_id nullable, visibility public/internal, body, timestamps |
| attachments | id, message_id, storage_key, filename, mime, size, scan_status, timestamps |
| ticket_events | id, ticket_id, actor, event_type, metadata minimizzata, occurred_at |
| ticket_read_receipts | ticket_id, reader_kind, reader_id, last_read_at |
| idempotency_keys | installation_id, actor/context, operation, key, request_hash, response_reference, expires_at |
| notifications | destinatario, canale, riferimento evento, stato invio, timestamp |
| sla_policies / sla_instances | P1: policy, calendario, scadenze, pause, violazioni |
| canned_responses / tags | P1: risposte, tag e relazioni |
| features / feature_votes / feature_tickets | P1: roadmap e collegamento richieste |
| knowledge_articles | P1: articolo, audience, lingua, prodotto, versione, stato |
| webhook_endpoints / webhook_deliveries | P1/P2: endpoint, eventi, tentativi e stato |
| integration_links | P1/P2: provider, issue/oggetto esterno, mapping ticket o feature |

Vincoli e indici:
- Unicità slug per workspace; installazione external_key per applicazione; account_key per installazione; external_user_id per account; ID esterni memorizzati come stringhe opache.
- account_key canonico non nullo evita duplicati in caso di tenant assente; garantire che sentinel account e tenant reali non collidano.
- reference leggibile unica per workspace (es. SD-000123, generazione concorrente sicura). ID pubblico e reference non sostituiscono autorizzazione.
- Un solo tipo di autore per messaggio; note interne non accessibili dall'API clienti.
- Coerenza tra workspace/app/installazione/account/utente e assignee/reparto: vincoli DB ove possibile e controlli applicativi atomici; testare riferimenti incrociati.
- Indici su application_id/state/last_activity_at, customer_account_id/requester_id, assignee_id/state, ticket_id/created_at; scegliere indici reali in base alle query.
- Usare transazioni per creazione ticket + primo messaggio + evento e per cambi di stato. Notifiche/job solo dopo commit; deduplicare elaborazioni.

## 6. API REST v1 (contratto iniziale)

Base URL: /api/v1. JSON, HTTPS, versionamento esplicito. Solo API server-to-server per widget; filtri e paginazione con limiti. Back office usa sessioni, policy e gli stessi servizi di dominio senza bisogno di esporre API admin pubbliche.

| Metodo e percorso | Funzione |
|---|---|
| GET /widget/config | Categorie, branding, funzionalità abilitate |
| GET /tickets | Elenco autorizzato del richiedente (o account se esplicitamente consentito) |
| POST /tickets | Crea ticket e messaggio iniziale |
| GET /tickets/{ticket} | Dettaglio pubblico e metadati |
| GET /tickets/{ticket}/messages | Messaggi pubblici paginati |
| POST /tickets/{ticket}/messages | Aggiunge risposta pubblica |
| POST /tickets/{ticket}/reopen | Richiesta di riapertura, con policy |
| POST /tickets/{ticket}/read | Marca lettura, idempotente |
| POST /uploads | Upload temporaneo autorizzato per ticket o nuova richiesta |
| GET /attachments/{attachment}/download | Stream protetto o URL temporaneo privato |
| GET /articles | P1: documentazione autorizzata |

### Autenticazione e contesto
La credenziale privata identifica la sola installazione e i permessi consentiti. Il backend del SaaS, autenticato, trasmette su ogni richiesta un contesto utente/tenant derivato server-side. Il formato del contesto deve essere coerente per GET e POST: proposta, header dedicati per identificativi e autorizzazioni minime, profilo opzionale in una richiesta di sincronizzazione autenticata. L'AI deve definire il contratto concreto e documentarlo in OpenAPI. Non mettere segreti o PII in query string; non usare token dell'utente SaaS come token Hub. L'Hub deve verificare binding e scope a ogni richiesta; il SaaS è il confine fiduciario per l'identità esterna. Gestire credenziali separate, revocabili, con audit e rotazione. Se compromessa, una credenziale deve restare confinata alla sua installazione; limitare sincronia di profilo e attributi delegati.

Esempio POST /tickets (contesto autenticato omesso deliberatamente dal body):
```json
{
  "category": "bug_report",
  "subject": "Errore esportazione PDF",
  "message": "L'esportazione non termina correttamente.",
  "context": {
    "module": "invoices",
    "app_version": "1.2.0",
    "correlation_id": "example-request-001"
  },
  "upload_ids": []
}
```
Risposta 201:
```json
{
  "data": {
    "id": "01JEXAMPLE00000000000000000",
    "reference": "SD-000123",
    "subject": "Errore esportazione PDF",
    "state": "new",
    "priority": "normal",
    "category": "bug_report"
  }
}
```
ID e valori dell'esempio sono dimostrativi. Definire resource esplicite: non serializzare modelli Eloquent integralmente.

- Header Idempotency-Key per creazione e invio messaggi; ripetizione equivalente non genera duplicati; stessa chiave con payload diverso => 409. TTL documentato, vincolo DB e transazioni per concorrenza.
- Errori JSON coerenti: code, message, errors per campo, request_id; status 401, 403/404 coerentemente con riservatezza risorse, 409, 422, 429 (Retry-After quando applicabile), 5xx.
- Retry del package solo per errori transitori e operazioni idempotenti, backoff con jitter e timeout configurabili. Distinguere timeout, assenza di connettività, errore validazione e autorizzazione.
- Allegati: upload temporaneo con scadenza, limite e binding al contesto; consumo una sola volta nella transazione messaggio; pulizia file orfani. Non accettare path/URL arbitrari. Per link download breve durata, scope e visibilità verificati.
- Mantenere docs/openapi.yaml con schemi, autenticazione, esempi, errori, paginazione e versioning; test contratto SDK/Hub.

## 7. Package support-sdk

Il package non contiene un database parallelo dei ticket. Il SaaS è il proxy server-side verso il servizio centralizzato.

Interfacce proposte:
```php
interface UserContextResolver
{
    public function resolve(): ExternalUserContext;
}
interface TenantContextResolver
{
    public function resolve(): ?ExternalTenantContext;
}
```
I DTO sono immutabili, tipizzati e contengono i soli dati necessari. Il resolver usa guard e tenancy del SaaS, non parametri passati direttamente dal widget. Se la tenancy è richiesta ma non risolta, negare le operazioni; distinguere da un'app dichiaratamente non multi-tenant.

Configurazione esemplificativa da implementare (namespace/nome Composer da definire):
```php
return [
    'enabled' => env('SUPPORT_ENABLED', true),
    'api_url' => env('SUPPORT_API_URL'),
    'api_token' => env('SUPPORT_API_TOKEN'),
    'application_id' => env('SUPPORT_APP_ID'),
    'installation_id' => env('SUPPORT_INSTALLATION_ID'),
    'user_resolver' => App\Support\UserResolver::class,
    'tenant_resolver' => App\Support\TenantResolver::class,
    'tenancy_required' => false,
    'widget' => [
        'position' => 'bottom-right',
        'primary_color' => '#0f766e',
        'locale' => 'it',
    ],
];
```
application_id e installation_id sono configurazioni di verifica, non fonti autoritative di scope per API. Esempio installazione finale (dopo pubblicazione package, non comandi già disponibili):
```bash
composer require tuaazienda/support-sdk
php artisan vendor:publish --tag=support-config
```
```blade
<livewire:support.widget />
```
Registrare componente/service provider secondo le versioni Livewire effettive. Prevedere fallback e matrice compatibilità (ad esempio supportare più major solo se testate). Evitare collisioni CSS/JS: risorse isolate, override configurabili, compatibilità con design del gestionale, nessuna dipendenza globale non necessaria. Non esporre token in HTML, proprietà pubbliche Livewire, closure serializzate, log o payload. Rimuovere/dismettere widget senza influenzare il SaaS.

## 8. Sicurezza, privacy e requisiti non funzionali

Questi requisiti sono obbligatori fin da P0:
- Controlli di accesso per oggetto (anche enumerando ID validi), scope per ogni query e policy nelle azioni. Nessun accesso inter-tenant, inter-installazione o inter-workspace.
- Autenticazione back office con protezione sessione, CSRF, password hashing e MFA almeno prima della produzione; rate limit per credenziali/utenti e operazioni.
- Validazione formati/lunghezze; escaping output, sanitizzazione eventuale Markdown/HTML; blocco script nei messaggi. Non usare contenuti cliente come comandi o template eseguibili.
- Allegati privati, limiti quantità/dimensione/tipi determinati server-side, naming casuale, non eseguibili, download attachment e controlli anti-malware prima della disponibilità in produzione. Policy MVP proposta: max 5 file / 10 MiB ciascuno, PDF, PNG, JPEG, TXT; modificabile previa verifica. Scartare HTML/SVG/eseguibili di default. Nessun accesso pubblico diretto.
- Trasporto cifrato, secret manager o configurazione protetta, backup cifrati con restore testato. Disabilitare debug in produzione e non esporre dettagli stack trace.
- Minimizzazione diagnostica tramite allowlist; niente password, access token, cookie, query complete, screenshot automatici, dati personali non necessari.
- Politica di conservazione, esportazione/rettifica/cancellazione o anonimizzazione definita con il responsabile privacy prima del go-live. Non promettere conformità legale automatica; definire ruoli, fornitori, informative e procedure applicabili.
- Audit di accessi amministrativi sensibili, revoche e azioni ticket, con dati minimizzati e protezione da modifiche non autorizzate. Note interne mai in notifiche, ricerche, esportazioni o serializzazioni lato cliente.
- Code asincrone per notifiche; errori tracciabili e retry limitati. Monitoraggio di latenza, 5xx, queue backlog, failed jobs, storage e upload scaduti.
- Accessibilità: focus trap per modale, focus ripristinato, tastiera, label, contrasto, annunci stato, responsive. UI italiana, i18n predisposta e date locali.
- Prestazioni iniziali: paginazione, no N+1, query indicizzate; target proposto P95 < 500 ms per letture API sotto carico nominale da definire, esclusi upload e rete. Misurare, non promettere SLA senza dati.
- Backup, restore drill, health/readiness endpoints non esposti con dettagli sensibili, runbook, ambienti separati e configurazione deployment ripetibile.

## 9. Interfaccia e navigazione

Design sobrio, riconoscibile e personalizzabile; non replicare prodotti proprietari.

Back office: menu laterale con Dashboard, Inbox, Clienti, Applicazioni/Installazioni, Reparti/Operatori, Categorie, Impostazioni e Audit. Aggiungere SLA, Roadmap, Knowledge base, Changelog, Report e Integrazioni quando disponibili. Non mostrare link a moduli non implementati.

Inbox: desktop con lista a sinistra e dettaglio a destra, desktop piccolo/mobile a schermate separate. Filtri persistenti per sessione; indicatori non letti e priorità non basati solo sul colore. Composer: tab Risposta al cliente / Nota interna con stile distinto, conferma dove opportuno.

Widget: nei SaaS, pulsante non invasivo; menu nuova richiesta, le mie richieste, guide (quando attive). Focus sul flusso apertura e risposta. Nessun secondo login e nessuna schermata amministrativa nel widget.

## 10. Piano di implementazione

| Fase | Priorità | Deliverable | Gate di accettazione |
|---|---|---|---|
| 0. Discovery | P0 | Inventario versioni, ADR stack e tenancy, repository e piano test | Dipendenze compatibili, decisioni aperte e confini concordati |
| 1. Fondazioni | P0 | Scaffold Hub, migrazioni, workspace/app/installazioni/account, utenti/ruoli, seed demo, credenziali e policy | Login operatore, isolamento e credenziali testati |
| 2. Ticket end-to-end | P0 | API v1, servizi dominio, state machine, messaggi, eventi, idempotenza, upload e API resource | Creazione, lettura, risposta e transizioni in test; tentativi cross-tenant negati |
| 3. Back office | P0 | Inbox, dettaglio, note, filtri, assegnazioni, dashboard, configurazione | Operatore può prendere in carico e rispondere; note private protette |
| 4. SDK + pilota | P0 | Package, resolver, widget, installazione in SaaS test non-tenant e multi-tenant | Percorso utente completo senza login aggiuntivo; switching tenant e outage testati |
| 5. Hardening e go-live | P0 | Notifiche, scansione file, MFA, audit, backup/restore, CI/CD, monitoraggio, documentazione operativa | Suite verde, restore verificato, checklist sicurezza; rilascio pilota approvato |
| 6. Efficienza | P1 | SLA, automazioni, macro, CSAT, report, KB | Scadenze testate, regole tracciabili, contenuti visibili solo agli autorizzati |
| 7. Product management | P1 | Bug linking, feature, voti, roadmap e changelog | Raggruppamento senza leakage; pubblicazione selettiva |
| 8. Integrazioni e AI | P2 | Webhook, issue sync, email inbound, assistente e suggerimenti AI | Idempotenza, controllo costi, supervisione, test sicurezza e isolamento |

Ogni gate richiede test reali e documentazione. Le fasi 6–8 non sono prerequisiti del lancio. Nessuna scadenza o costo viene stimato senza conoscere team, repository e infrastruttura.

## 11. Test e criteri di accettazione MVP

Obbligatori, preferibilmente feature/integration test oltre agli unit test:
1. Due applicazioni, due installazioni per applicazione, due tenant nella stessa installazione e almeno due workspace demo. Verificare che ID esterni/email uguali non fondano le identità.
2. Un utente autenticato crea un ticket da SaaS non multi-tenant, allega un file ammesso e riceve reference; un altro utente non può leggerlo.
3. Un utente tenant A crea un ticket; tenant B non può leggere/rispondere/riaprire/scaricare file, anche conoscendo l'ID. Cambio tenant durante sessione rilevato dal resolver.
4. Una credenziale revocata, scaduta o di altra installazione non può accedere. Scope read-only non crea ticket.
5. Referente tenant con permesso vede soltanto ticket condivisi ammessi; revoca toglie accesso. Default privato funziona.
6. Operatore autorizzato risponde e assegna; operatore non autorizzato non vede ticket, conteggi, risultati di ricerca, allegati o report degli altri prodotti/workspace.
7. Nota interna non compare in payload, widget, badge, email o export cliente. Allegato interno non è scaricabile da cliente.
8. Validazione categoria, priorità e transizioni; cliente non può impostare ruolo operatore/stato arbitrario. Risposta riprende ticket in attesa; riapertura rispetta policy.
9. Doppio click, retry dopo timeout e richieste concorrenti con stessa chiave non duplicano ticket/messaggi/notifiche. Payload diverso con stessa chiave produce conflitto.
10. File troppo grandi, MIME non consentito, ID upload di altro utente, file in quarantena, path traversal e XSS vengono respinti o neutralizzati; upload temporanei scaduti puliti.
11. Hub offline: SaaS resta navigabile; bozza conservata, messaggio chiaro, retry non duplica; nessuna notifica di successo falsa.
12. Messaggi e ticket paginati, ordinamento ultimo aggiornamento e ricerca funzionanti; assenza di N+1 nelle viste principali.
13. UI mobile e desktop, navigazione con tastiera, schermate vuote/errori/loading e localizzazione italiana.
14. Backup e restore in ambiente non di produzione; migrazioni nuove e aggiornamenti verificati; nessun segreto nei log o HTML.
15. Suite Hub + SDK su matrice PHP/Laravel/Livewire dichiarata; almeno due piccoli progetti host di test o installazioni pilota per la tenancy.

## 12. Deliverable tecnici e Definition of Done

- Repository Hub funzionante e separatamente package installabile.
- README locali, file .env.example senza segreti, istruzioni per bootstrap, migrazioni, seed, worker, scheduler e test.
- Seed fittizi per operatore, prodotti, installazioni, tenant, categorie e ticket; nessuna credenziale demo riutilizzabile in produzione.
- Documentazione OpenAPI, guida di integrazione SDK con esempi di resolver non-tenant e tenant, matrice di compatibilità.
- ADR per decisioni architetturali e modello autorizzativo; diagramma entità/relazioni aggiornato.
- CI con test, formatter/static analysis ove configurata, scansione dipendenze, build verificata.
- Runbook di deploy, backup/restore, monitoraggio, revoca/rotazione token, errori comuni, rollback compatibile con migrazioni.
- Stato implementazione con test effettivamente eseguiti, limitazioni e attività escluse.
- Funzione dimostrabile da browser in ambiente test: apertura dal widget, risposta operatore, lettura cliente, isolamento tenant.

Done = funzionalità reale end-to-end, verifiche autorizzative, test automatici passati, nessun TODO critico, documentazione aggiornata e nessuna regressione nota. Una demo con dati finti non equivale a MVP funzionante; non chiamare il sistema production-ready prima del gate 5 e della verifica del committente.

## 13. Decisioni ancora da confermare

L'AI deve mantenere queste decisioni modificabili e non trattarle come già approvate:
- Nome commerciale, repository, dominio e branding definitivo.
- Versioni Laravel/PHP/Livewire e sistema di tenancy di ogni software, guard, design system.
- Hosting, storage, email provider, scanner allegati, volume utenti/ticket atteso.
- Ruoli e accessi reali dei referenti aziendali, visibilità ticket condivisi, regole di assegnazione.
- Limiti e tempi di conservazione, calendario SLA, notifiche.
- Scelta di Filament e versione compatibile; MVP polling versus realtime.
- Commercializzazione futura: onboarding di workspace, billing e self-service fuori MVP.
- Provider AI e servizi esterni, valutazione privacy e costi: opt-in e solo nelle fasi previste.

**Ordine raccomandato:** realizzare prima un percorso completo su un prodotto pilota, verificare isolamento e tenancy su un secondo prodotto, quindi distribuire l'SDK agli altri SaaS. Non partire da roadmap, AI o automazioni prima che il core funzioni in modo affidabile.
