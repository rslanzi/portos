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

## Accesso

- `CustomerAccountPolicy`: visibile a chi vede il prodotto.

## Decisioni

- [ADR-0001](../../../docs/adr/0001-mappa-dei-bounded-context.md)
