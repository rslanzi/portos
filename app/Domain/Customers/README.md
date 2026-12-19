# Customers

Customer boundaries and external identities of SaaS users. Authenticates nobody: it receives the context from the SaaS backend.

## Language

- **Customer account**: an external tenant, or the single account of an installation without tenants.
- **External identity**: a SaaS user inside an account.

## Invariants

- `account_key` is unique per installation: `installation` or `tenant:{id}`.
- External IDs are opaque, case-sensitive, never merged by email.
- Disabled accounts or identities are rejected.

## Use cases

- `ResolveExternalIdentityAction`: finds or creates account and identity and updates the profile. Call it outside transactions.

## Entry points

- `PUT /api/v1/identity` syncs the current user.
- `ResolveRequester` middleware: from the `X-Support-*` headers to the `Requester`.

## Access

- `SyncedIdentity`: looks up a user within installation and tenant.
- `CustomerAccountPolicy`: visible to whoever sees the product.

## Back office

`CustomerAccountResource`: list of visible customers; admins disable them (`SetCustomerAccountActiveAction`).

## Decisions

- [ADR-0001](../../../docs/adr/0001-bounded-context-map.md)
