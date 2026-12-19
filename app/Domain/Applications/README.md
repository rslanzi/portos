# Applications

Registered SaaS products, installations, API credentials, categories and per-product access. Owns no customers or tickets.

## Language

- **Application**: a SaaS product. **Installation**: one instance/environment of it.
- **Credential**: a Sanctum token of an installation, with the `tickets:read` and `tickets:write` scopes.

## Invariants

- A credential identifies exactly one installation; only its digest is stored.
- Expired or revoked credential, or inactive installation, product or workspace: `401`.
- An operator session never authenticates the API.
- A product's departments, users and categories belong to its workspace (database constraints).

## Use cases

- `IssueApiCredentialAction`: issues a credential; the plain token is available only at creation.
- `RevokeApiCredentialAction`: expires a credential of the given installation.

The caller authorises who invokes them (`InstallationPolicy`).

## Back office

`ApplicationResource` (admins only) with installations, credentials and categories. Use cases: `SaveApplicationAction` (also creates the default categories), `SaveInstallationAction`, `SaveCategoryAction`.

## Access

- `AccessibleApplications`: admins see their workspace; others see the products assigned to them or to their departments.
- `ApplicationCategories`, `ApplicationSettings` (`config.tenant_sharing`).
- Installations: admins only. Categories: readable with the product, editable by admins.

## Entry points

- `ResolveInstallationScope` middleware, after `auth:sanctum`: puts the `InstallationScope` on the request.
- `support` limiter: 600 requests per minute per installation, 120 per user.

## Decisions

- [ADR-0003](../../../docs/adr/0003-filament-and-sanctum.md)
