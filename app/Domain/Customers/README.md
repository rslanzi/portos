# Customers

Perimetri cliente e identità esterne degli utenti dei SaaS. Non autentica nessuno: riceve il contesto dal backend del SaaS.

## Linguaggio

- **Customer account**: tenant esterno, o account unico di un'installazione senza tenant.
- **External identity**: utente del SaaS dentro un account.

## Invarianti

- `account_key` unico per installazione: `installation` oppure `tenant:{id}`.
- ID esterni opachi, sensibili alle maiuscole, mai uniti per email.
- Account o identità disattivati vengono rifiutati.

## Use case

- `ResolveExternalIdentityAction`: trova o crea account e identità e aggiorna il profilo. Va chiamata fuori da transazioni.

## Ingressi

- `PUT /api/v1/identity` sincronizza l'utente corrente.
- Middleware `ResolveRequester`: dagli header `X-Support-*` al `Requester`.

## Accesso

- `SyncedIdentity`: cerca un utente dentro installazione e tenant.
- `CustomerAccountPolicy`: visibile a chi vede il prodotto.

## Back office

`CustomerAccountResource`: elenco dei clienti visibili; gli admin li disattivano (`SetCustomerAccountActiveAction`).

## Decisioni

- [ADR-0001](../../../docs/adr/0001-mappa-dei-bounded-context.md)
