# Applications

Prodotti SaaS registrati, installazioni, credenziali API, categorie e accessi per prodotto. Non possiede clienti né ticket.

## Linguaggio

- **Application**: prodotto SaaS. **Installation**: sua istanza/ambiente.
- **Credenziale**: token Sanctum di un'installazione, con scope `tickets:read` e `tickets:write`.

## Invarianti

- Una credenziale identifica una sola installazione; di essa si salva solo il digest.
- Credenziale scaduta o revocata, o installazione, prodotto o workspace inattivi: `401`.
- Una sessione operatore non autentica mai l'API.
- Reparti, utenti e categorie di un prodotto appartengono al suo workspace (vincoli di database).

## Use case

- `IssueApiCredentialAction`: emette una credenziale; il token in chiaro è disponibile solo alla creazione.
- `RevokeApiCredentialAction`: fa scadere una credenziale dell'installazione indicata.

L'autorizzazione di chi le invoca spetta al chiamante (`InstallationPolicy`).

## Back office

`ApplicationResource` (solo admin) con installazioni, credenziali e categorie. Use case: `SaveApplicationAction` (crea anche le categorie predefinite), `SaveInstallationAction`, `SaveCategoryAction`.

## Accesso

- `AccessibleApplications`: gli admin vedono il proprio workspace; gli altri i prodotti assegnati o dei propri reparti.
- `ApplicationCategories`, `ApplicationSettings` (`config.tenant_sharing`).
- Installazioni: solo admin. Categorie: lettura con il prodotto, modifica agli admin.

## Ingressi

- Middleware `ResolveInstallationScope`, dopo `auth:sanctum`: mette in request l'`InstallationScope`.
- Limiter `support`: 600 richieste al minuto per installazione, 120 per utente.

## Decisioni

- [ADR-0003](../../../docs/adr/0003-filament-e-sanctum.md)
