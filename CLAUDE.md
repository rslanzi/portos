<laravel-boost-guidelines>
=== .ai/20-project-contexts rules ===

# Project Contexts

Support Desk (product name: Portos): a centralised help desk (the Hub) for several Laravel SaaS products, connected through the `support-sdk` package over a server-to-server API. Specification: `docs/development-plan.md`. Full map: `docs/architecture.md`. This repository holds the Hub; the SDK is not a module of the application.

## Bounded contexts

Planned ([ADR-0001](docs/adr/0001-bounded-context-map.md)): create a folder only when needed, after the user confirms.

| Context | Owns | Talks to |
| --- | --- | --- |
| `Workspaces` | workspaces, members and roles, departments | - |
| `Applications` | products, installations, API credentials, categories, per-product access | `Workspaces` |
| `Customers` | customer accounts, external identities | `Applications` |
| `Tickets` | tickets, messages, attachments, events, read receipts, idempotency, workflow | `Workspaces`, `Applications`, `Customers` |
| `Notifications` | emails and internal alerts | `Tickets` events; recipients from `Workspaces`, `Customers` |
| `Audit` | log of sensitive access, revocations, administrative actions | none (called by all; `AuditScopeContract` implemented by `Workspaces`) |

P1/P2, not to be implemented now: `KnowledgeBase`, `Feedback`, `Sla`, `Integrations`, `Ai`. Reporting is Queries in the owning modules, not a context.

## Glossary

- **Hub**: this application. **SDK**: the `support-sdk` package installed in each SaaS.
- **Workspace**: organisation that provides support. It is not the SaaS's customer company.
- **Application**: SaaS product registered in a workspace.
- **Installation**: instance/environment of a product, with its own credentials.
- **Customer account**: customer boundary of an installation (external tenant, or a technical account when the SaaS is not multi-tenant).
- **External identity**: SaaS user, identified by stable IDs (opaque strings), never by email.
- **Requester**: external identity that opens the ticket. **Agent**: internal operator (`App\Models\User`).
- **Department**: work queue. **Category**: per-product classification; distinct from the department.
- **Reference**: human-readable ticket code (`SD-000123`), unique per workspace.
- **Internal note**: message visible to operators only.

## Project-specific rules

### Isolation and identity

- Workspace, application and installation come only from the API credential, never from request parameters.
- User/tenant context comes from the SaaS backend; the Hub checks binding and scope on every request.
- Every query, count, search, export, download and job is filtered by scope. Out-of-scope resource: `404`.
- Default ticket visibility: private to the requester. Tenant sharing is explicit.
- Internal notes and their attachments never reach the customer (API, email, badges, export).
- Cross-access tests are mandatory: workspace, installation, tenant, requester.

### Data and workflow

- Public IDs are ULIDs; timestamps are UTC; IDs and emails repeated across installations do not mean the same person.
- `account_key` is always set; the sentinel key never collides with real tenants.
- State transitions live only in `Tickets/StateMachines`: `new`, `assigned`, `in_progress`, `waiting_customer`, `waiting_internal`, `resolved`, `closed` (terminal).
- Priority: `low`, `normal` (default), `high`, `urgent`; set only by an operator or a rule.
- Impact (`impact`): `low`, `medium`, `high`, optional, given by the customer; it does not change the priority.
- Closing a `resolved` ticket: manually by an operator, or automatically after 7 days without new activity.
- Reopening is explicit only: a reply does not reopen a `resolved` ticket; replies on `resolved` and `closed` are refused (`409`).
- Ticket and message creation: `Idempotency-Key` header; same key with a different payload = `409`.
- Attachments: private disk, at most 5 files of 10 MiB, PDF/PNG/JPEG/TXT, temporary uploads that expire.
- No destructive deletion of tickets in ordinary use.

### Database

- MySQL 8.4, in development, test and production.

### API

- Only `/api/v1`, server-to-server; the back office uses sessions and the same Actions/Queries.
- Contract in `docs/openapi.yaml`, updated with every endpoint change.
- User context in the `X-Support-*` headers; identity synced with `PUT /identity` ([ADR-0004](docs/adr/0004-widget-api-contract.md)).
- Errors: `code`, `message`, `errors`, `request_id`. Pagination: `page`, `per_page` (max 100).
- Every customer read goes through `Tickets/Queries/CustomerTickets`.
- HTTP tests: `mutates()`, not `covers()` (it would limit coverage).

### Language

- Code, API, tables, identifiers and documentation are in English.
- The interface is translated: English source strings in `__()`, Italian translations in `lang/it.json`.

### Scope

- MVP (P0) first: a working vertical slice, no mockups or disconnected CRUD. P1/P2 only on request.
- Back office in Filament (`/admin`), credentials with Sanctum ([ADR-0003](docs/adr/0003-filament-and-sanctum.md)).
- Filament with `strictAuthorization()`: every policy declares all the abilities used; every resource filters with its own module's Query.
- Fictitious data only in seeds, tests and demos.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.6. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `vendor/bin/sail composer show --direct` to list direct dependencies with versions, or `vendor/bin/sail composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `vendor/bin/sail artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `vendor/bin/sail artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `vendor/bin/sail artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/sail bin pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== rslanzi/laravel-agents/00-working-agreement rules ===

# Working Agreement and Agent Boundaries

## Working agreement (read first)

Before writing code:

0. Respect the agent boundaries below: know what needs the user's confirmation before you start.
1. Read the project-specific guidelines (`.ai/guidelines/`, and the `.ai/rules/` files whose globs match the paths you will touch, when that folder exists).
2. Find the bounded context the change belongs to (`app/Domain/{Context}`) and read its `README.md`. If none fits, propose a new context to the user before creating it.
3. Look at sibling files and reuse existing Actions, Queries, factories and components.
4. Use Laravel Boost `search-docs` for version-specific APIs, and `database-schema` before writing migrations or models.

While writing code:

5. Follow TDD: failing test, minimum code, refactor.
6. Keep it simple (KISS), build only what is needed now (YAGNI), and respect SOLID and the module boundaries.

Before finishing:

7. Run Rector, Pint, PHPStan and Pest in this order (`composer fix` if defined), including `tests/Unit/ArchitectureTest.php`. All must be green, without ignores or skipped tests.
8. If the change involves an architectural decision (see "Architecture Decision Records"), write or update the ADR in `docs/adr/` in the same change. Update the module `README.md`, `docs/architecture.md`, translations and API docs when the change touches what they describe, and add the `CHANGELOG.md` entry (see "Documentation").
9. End with the final summary described below.

## Agent boundaries

What you may do on your own, what needs the user's confirmation, and how to report back.

### Stop and ask before you

- upgrade a major version of a dependency (adding or removing any dependency already needs approval);
- create a new bounded context, a new top-level folder, or move models between contexts;
- relax, skip or delete a test or an architecture rule;
- edit an existing migration, or write a migration that drops or renames columns/tables or rewrites data;
- run anything destructive or with external effects: `migrate:fresh`, `migrate:rollback`, `db:wipe`, deleting files outside your change, sending real emails/SMS/payments, calling production APIs;
- touch `.env`, credentials, CI/CD configuration, deployment scripts or production data;
- change authentication, authorization (policies, gates, roles) or anything security-sensitive beyond the task;
- implement something when the requirement is ambiguous or two reasonable readings lead to different designs.

When you ask, give the options and your recommendation in one or two sentences.

### Never

- commit secrets, tokens or real personal data (including in tests, seeders and fixtures);
- disable or weaken a check (`@phpstan-ignore`, `--no-verify`, `markTestSkipped`, lowering PHPStan level) to get green;
- push, merge, tag or deploy unless the user asked you to;
- invent APIs: if you are unsure a method exists in the installed version, check with `search-docs` or the vendor source.

### Scope discipline

- Do the task that was asked. Note unrelated problems you find in the final summary instead of fixing them in the same change.
- Keep changes small and reviewable. If the task turns out much bigger than expected, stop and propose a plan.
- Leave the code at least as clean as you found it, inside the files you touch.

### Final summary

End every task with a short report:

1. **What changed** and why, grouped by context.
2. **Tests**: which tests were added or changed and the result of the quality gates (Pint, Rector, PHPStan, Pest).
3. **Decisions**: the ADR written or updated, if any.
4. **Open points**: assumptions you made, things you could not verify, follow-ups you recommend.

=== rslanzi/laravel-agents/01-engineering-principles rules ===

# Engineering Principles

These principles decide every design choice in this project. When two rules seem to conflict, prefer the simplest solution that keeps the tests green and the architecture tests passing.

## KISS: keep it simple

- Write the most direct code that solves today's requirement. A readable `if` beats a clever abstraction.
- Prefer Laravel's built-in features (validation, policies, events, queues, casts, Form Requests) over custom infrastructure.
- One class, one reason to exist. If a class name needs "And" or "Manager", split it.
- Keep methods short (rule of thumb: under ~20 lines) and use early returns instead of nested conditionals.
- No magic: avoid dynamic method calls, `__call`, string-based class resolution and hidden side effects in accessors.

## YAGNI: you aren't gonna need it

- Do not add interfaces, base classes, configuration options, events or abstraction layers "for later". Add them when a second real use case or a test needs them.
- Plain CRUD entities without cross-record invariants stay plain Eloquent models. Do not wrap them in repositories, Actions or DTOs until a real invariant or a second caller appears.
- Do not write code paths, parameters or settings that no test exercises.
- Delete dead code instead of commenting it out.

## SOLID, applied to Laravel

- **Single Responsibility**: controllers, Livewire components and Filament resources only translate input and output; Actions hold one use case each; Queries only read; Services hold reusable domain computations without persistence.
- **Open/Closed**: extend behaviour with new Actions, new enum cases, new listeners or new contract implementations, not by adding flags and `switch` branches to existing classes.
- **Liskov Substitution**: every implementation of a `Contract` (real, null or fake) honors its documented behavior: preconditions, postconditions, exceptions and events (see "behavioral contract"). A shared contract test proves it for each implementation.
- **Interface Segregation**: contracts are small and owned by the consumer (the module that needs the capability defines the interface it needs, nothing more).
- **Dependency Inversion**: depend on contracts for external systems (payment gateways, SMS, mail providers, other modules) and bind implementations in a service provider. Inject dependencies through the constructor; never call `app()`/`resolve()` inside domain code.

## DRY, with care

- Remove duplication of knowledge (business rules, state transitions, validation rules), not duplication of shape. Two similar-looking snippets that change for different reasons are not duplication.
- Reuse existing components, Actions, Queries and factory states before writing new ones. Search the codebase first.

## Clean code

- Names are meaningful, pronounceable and searchable: no magic numbers (use named constants or enums), no abbreviations, one word per concept (`getUser`, not `getUserInfo`/`getUserData`), no context the class already gives (`Car::$make`, not `Car::$carMake`).
- Functions do one thing at one level of abstraction, and their name says what they do, side effects included (`createOrReturnProfile()`, not `getProfile()`). Two arguments or fewer; with more, group them in a DTO or value object.
- No boolean flag parameters: write two methods (`createFile()`, `createTempFile()`).
- Encapsulate conditionals in named methods (`$article->isPublished()`), avoid negative names (`isPresent()`, not `isNotMissing()`), and replace `switch`/`instanceof` on a type with polymorphism or an enum method.
- No global state, no singletons, no mutable data shared between calls: pass dependencies in.
- Use `===`/`!==`, `??` for defaults, and typed default arguments instead of `?:` inside the body.
- No fluent setters returning `$this`, except in builders.
- Comments explain *why*. If a comment explains *what*, rename or extract instead.

## Naming

- Name Actions as verb + noun + `Action` (`ConfirmOrderAction`), Events in past tense (`OrderConfirmed`), Listeners as what they do (`SendConfirmationEmail`), Queries as what they return (`OverdueInvoices`), Exceptions as what went wrong (`ProductOutOfStockException`), enums in the singular (`OrderStatus`) with PascalCase cases.

=== rslanzi/laravel-agents/02-modular-architecture rules ===

# Modular Architecture (DDD-style bounded contexts)

The application is organized by business capability, not by file type. Each module is a bounded context under `app/Domain/{Context}`. Each module also owns its delivery layer: HTTP (controllers, Form Requests, API Resources) in `app/Domain/{Context}/Http`, its route files in `app/Domain/{Context}/Routes`, and Livewire components in `app/Domain/{Context}/Livewire`. It owns its persistence (`Database/Migrations`, `Database/Factories`, `Database/Seeders`), its authorization (`Policies/`) and its wiring (`Providers/`). Everything about a capability lives in one folder, and the folders a module shares with a Laravel application (`Database`, `Routes`, `Providers`) mirror the application's own root folders.

Filament is the exception: it stays in `app/Filament` so that panel discovery and the `make:filament-*` generators keep working unchanged, but its content is organized by the same contexts (`app/Filament/Resources/{Context}/...`).

Inside a module there are two rings:

- **Delivery** (`Http/`, `Routes/`, `Livewire/`, plus the context's folder in `app/Filament`): the outer shell. It validates, authorizes, builds DTOs and calls Actions and Queries.
- **Core** (everything else: Actions, Models, Services, Queries, Events, Listeners, Jobs, DTO, Enums, Contracts, Policies, Database...): the business logic. It never depends on the delivery ring, of its own module or of any other.

`Providers/` is neither: it wires the module into the application (contract bindings, event listeners, migrations, Livewire components), so it may reference both rings and holds no logic.

Only app-wide wiring stays outside `app/Domain`: `AppServiceProvider`, Filament panel providers, global middleware, layouts and screens that combine several modules.

## Layout

```
app/
├── Domain/
│   ├── {Context}/                 # e.g. Ordering, Billing, Customers, Catalog, Inventory
│   │   ├── Actions/               # one use case per class, the only place that writes
│   │   ├── Contracts/             # behavioral contracts this context needs (ports), implemented elsewhere
│   │   ├── DTO/                   # readonly input/output data objects
│   │   ├── Database/
│   │   │   ├── Factories/         # model factories for this context
│   │   │   ├── Migrations/        # migrations of this context's tables
│   │   │   └── Seeders/
│   │   ├── Enums/                 # backed enums for finite states
│   │   ├── Events/                # domain events, past tense
│   │   ├── Exceptions/            # domain exceptions with meaningful names
│   │   ├── Http/                  # the module's delivery layer (outer shell)
│   │   │   ├── Controllers/       # thin controllers, one Action or Query per method
│   │   │   ├── Requests/          # Form Requests: validation only, build the DTO
│   │   │   ├── Resources/         # Eloquent API Resources
│   │   │   └── Middleware/        # only middleware specific to this module
│   │   ├── Jobs/                  # queued work, delegates writes to Actions
│   │   ├── Listeners/             # react to other contexts' events, delegate writes to Actions
│   │   ├── Livewire/              # delivery: this module's Livewire components
│   │   ├── Models/                # Eloquent models owned by this context
│   │   ├── Policies/              # authorization of this context's models (auto-discovered)
│   │   ├── Providers/             # {Context}ServiceProvider: bindings, listeners, migrations, Livewire
│   │   ├── Queries/               # read-only query objects
│   │   ├── Routes/
│   │   │   ├── web.php            # this module's web routes (web middleware)
│   │   │   └── api.php            # this module's API routes, if any (api middleware, /api prefix)
│   │   ├── Services/              # stateless domain computations, no persistence
│   │   ├── Settings/              # typed settings for this context (if used)
│   │   ├── StateMachines/         # allowed state transitions
│   │   ├── README.md              # the module's contract with the rest of the application
│   │   └── {AggregateRoot}.php    # only when the context has real invariants
│   └── Shared/                    # shared kernel: value objects, enums and services used by many contexts
├── Http/                          # only app-wide pieces: global middleware
├── Livewire/                      # only components that span several modules (layout, global search)
├── Filament/                      # admin panel, organized by context
│   ├── Resources/{Context}/       # e.g. Resources/Ordering/Orders/OrderResource.php
│   ├── Pages/{Context}/           # context pages; cross-module pages (Dashboard) at the root
│   ├── Widgets/{Context}/         # context widgets; cross-module widgets at the root
│   └── Navigation/                # navigation groups, shared panel helpers
├── Models/User.php                # the only model outside app/Domain
└── Providers/                     # AppServiceProvider and Filament panel providers only
database/
└── migrations/                    # framework tables only (users, cache, jobs, sessions)
routes/
├── web.php                        # app-wide routes only (home, locale switch, redirects)
└── console.php
```

Register module routes once in `bootstrap/app.php`; a new module's routes are then picked up with no extra wiring. Web and API routes are separate files, so API routes never get the session and CSRF of the `web` group:

```php
use Illuminate\Support\Facades\Route;

->withRouting(
    web: __DIR__.'/../routes/web.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    then: function (): void {
        foreach (glob(base_path('app/Domain/*/Routes/web.php')) ?: [] as $routes) {
            Route::middleware('web')->group($routes);
        }

        foreach (glob(base_path('app/Domain/*/Routes/api.php')) ?: [] as $routes) {
            Route::middleware('api')->prefix('api')->name('api.')->group($routes);
        }
    },
)
```

Use a route name prefix per module (`ordering.orders.show`). In `api.php` declare the version: `Route::prefix('v1')->name('v1.')->group(...)` (see "API Conventions").

Each module has one service provider, `app/Domain/{Context}/Providers/{Context}ServiceProvider.php`, registered in `bootstrap/providers.php` (`php artisan make:provider` adds the entry: move the class into the module and fix the entry). It binds the module's contracts, registers its listeners and Livewire components, and loads its migrations:

```php
public function boot(): void
{
    $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
}
```

Create migrations in the module: `php artisan make:migration create_orders_table --path=app/Domain/Ordering/Database/Migrations`. Migrations of framework tables (`users`, `cache`, `jobs`, `sessions`) stay in `database/migrations`. Module migrations run during the tests but their `down()` does not: exclude them from coverage in `phpunit.xml` (`<source><exclude><directory>app/Domain/*/Database</directory></exclude></source>`), as Laravel's own `database/` folder is.

Policies live in `app/Domain/{Context}/Policies`, named `{Model}Policy`: Laravel discovers `App\Domain\Ordering\Policies\OrderPolicy` for `App\Domain\Ordering\Models\Order` with no registration.

Create only the sub-folders a context actually needs (YAGNI). An empty `StateMachines/` folder is noise.

## Rules

- **Models belong to a context.** `App\Models` contains only `User`. Every new Eloquent model goes into `app/Domain/{Context}/Models`.
- **The module core does not know about delivery.** The core never uses `Request`, sessions, responses, Filament or Livewire, and never uses its own or another module's `Http`, `Livewire` or `Filament` namespace. The dependency goes one way: `Http/Livewire/Filament -> Actions/Queries -> Models`, never the opposite. Eloquent, events, queues and other Laravel core features are allowed everywhere.
- **Presentation is thin.** Module controllers, Livewire components, Filament resources and console commands validate input (Form Requests or `validate()`), authorize (policies), build a DTO, call one Action or Query, and return a response. No business rules there.
- **Delivery serves its own module.** A controller or Livewire component in `Ordering`, or a Filament resource in `app/Filament/Resources/Ordering`, calls Ordering's Actions and Queries. If a screen needs data from several modules, read it through the other modules' Queries; never call another module's Actions from delivery code. A screen that is really about several modules (e.g. the admin dashboard) lives at the root of `app/Filament/Pages` or in the app-wide `app/Livewire`.
- **Filament follows the contexts without leaving `app/Filament`.** Put every resource, page and widget under the subfolder of its context (`Resources/Ordering/`, `Widgets/Billing/`); the panel's standard `discoverResources()`/`discoverPages()`/`discoverWidgets()` scan subfolders, so nothing else changes. When you generate with `make:filament-*`, give the class its context namespace (or move it right after) so it never stays at the root by mistake. Navigation groups mirror the contexts.
- **Livewire components live in their module.** Class-based components go in `app/Domain/{Context}/Livewire` (generators write to `app/Livewire`: move the class right after) and are registered in the module's service provider. Livewire 4 single-file or multi-file components live with the views, in `resources/views/{context}/`, under a per-context namespace. The registration API differs between Livewire 3 and 4: check the installed version with `search-docs`. Blade views stay in `resources/views/{context}/` so Vite and Tailwind keep scanning one place.
- **Only Actions write.** Calls such as `create()`, `save()`, `update()`, `delete()`, `updateOrCreate()` happen inside Actions (or aggregate root methods). Jobs and Listeners delegate writes to Actions. Presentation code never calls Eloquent mutators directly.
- **Aggregates protect invariants.** When a group of models has cross-record rules (e.g. a stock ledger whose reservations and movements must never take stock below zero), expose a single aggregate root class with intention-revealing methods (`reserve()`, `release()`, `receive()`) and forbid direct writes to its models from outside the context with an architecture test.
- **Plain CRUD stays plain.** Lookup or reference entities without invariants (e.g. `Country`, `Currency`, `TaxRate`, `Role`) may be edited through Filament's standard create and edit pages, with no Action. Code you write that saves or deletes them (a custom table action, a listener) still goes through an Action, as the architecture test requires. Introduce richer Actions only when an invariant appears.
- **Contexts talk through events and contracts.**
  - To react to something that happened elsewhere, listen to that context's domain event; register listeners in the listening module's service provider.
  - To ask another context for something synchronously, define a small interface in the consuming context's `Contracts/` and implement it in the providing context; bind it in the consuming module's service provider.
  - Never call another context's Actions directly. Reading another context's Models or Queries is allowed only when the architecture test allows it.
- **Shared kernel is small and explicit.** Put in `Domain/Shared` only things truly used by many contexts (money/value objects, common enums, plan/module registry). A cross-cutting service that must run inside the same transaction (e.g. an audit log) may be called directly by every context, but must itself not depend on any other context.
- **Transactions live in Actions.** Wrap multi-step writes in `DB::transaction()` inside the Action. Dispatch events that other contexts react to after commit (`ShouldDispatchAfterCommit` or `DB::afterCommit`) unless the reaction must be atomic with the change.
- **Factories live with their models.** Factories go in `app/Domain/{Context}/Database/Factories`, declare `protected $model = Model::class;` explicitly, and are called directly: `CustomerFactory::new()->create()`. Models do not use the `HasFactory` trait, so `Model::factory()` is not available: when a package or generator needs it (some Filament and seeding tools do), add `HasFactory` with `newFactory()` to that model and note the exception in the module README.

## Building blocks

- **Action**: `final readonly class`, constructor injection, one public `execute()` with full types; takes a DTO or scalar ids, never a `Request`; wraps multi-step writes in `DB::transaction()`; throws a named domain exception instead of returning `false`/`null`.
- **DTO**: `final readonly class` with promoted public properties.
- **Controller**: single-action (`__invoke`), final, in `Http/Controllers`; calls one Action or Query.
- **Form Request**: validation only, no `authorize()` (the controller calls `Gate::authorize()`); `toData()` builds the DTO, so the Action never sees a `Request`.
- **Query**: reads and returns data, never writes; `query()`, selected columns, eager loading.

Follow the `domain-building-blocks` skill for complete, annotated examples of each.

### Contract (port) between contexts: a behavioral contract

A contract between modules is an interface in the consuming context's `Contracts/` (suffix `Contract`) whose PHPDoc states the **behavior** every implementation must honor: `@pre`, `@post`, `@throws` and `@event` on every public method. A shared contract test (`tests/Feature/Contracts/{Context}/{ContractName}Test.php`) runs the same expectations on the real implementation and on every fake through a Pest dataset; fakes live in `tests/Fakes/{Context}/`. Changing behavior is a breaking change that needs an ADR.

Before writing or changing a contract, its implementations or its fakes, follow the `behavioral-contracts` skill: it has the full rules, an annotated example and the contract test template.

## Architecture tests are the source of truth

`tests/Unit/ArchitectureTest.php` (published by `php artisan agents:install`) enforces these rules: module core (every folder but `Http`, `Routes`, `Livewire` and `Providers`, plus `Domain/Shared`) independent from delivery, no `DTOs/`, `Factories/`, `Migrations/` or `Seeders/` folders at the module root, thin final controllers that extend no base class, Form Requests in the module `Http` layer without `authorize()`, final readonly Actions with `execute()`, readonly DTOs, final events, enums, exceptions, contracts with `@post` and a contract test, Filament grouped by context, no Eloquent writes in delivery code, Jobs or Listeners, at most `User` in `App\Models`.

Keep it up to date. When you add a context, a contract or an invariant, extend the arch rules in the same change, and run it before moving models or adding contexts:

```php
arch('Inventory models are only mutated inside Inventory')
    ->expect('App\Domain\Inventory\Models')
    ->toOnlyBeUsedIn('App\Domain\Inventory');

arch('Billing never calls Ordering actions, it reacts to its events')
    ->expect('App\Domain\Billing')
    ->not->toUse('App\Domain\Ordering\Actions');
```

Give each `arch()` rule a single target namespace: with a list of targets, `not->toUse()` can pass even when one of them violates the rule. To apply a rule to the same layer of every module, loop over `domainLayer('Actions')` as the published test does.

=== rslanzi/laravel-agents/03-tdd-workflow rules ===

# Test-Driven Development

Every behaviour change starts with a failing test. Tests are the specification; code exists to make them pass.

## The loop (Red, Green, Refactor)

1. **Red**: write the smallest test that describes the next piece of behaviour. Run it and confirm it fails for the expected reason (not a typo or a missing import).
2. **Green**: write the minimum production code that makes the test pass. No extra branches, options or abstractions.
3. **Refactor**: with the test green, remove duplication, improve names and move code to the right layer. Re-run the tests after each step.
4. Repeat for the next behaviour, including failure modes (invalid input, forbidden user, violated business rule, concurrent change).

When fixing a bug, first write a test that reproduces it, watch it fail, then fix it.

Pure copy, styling or layout-only changes do not need new tests.

## What to test where

| Layer | Test type | Location | Focus |
| --- | --- | --- | --- |
| Actions, aggregates, state machines | Feature (with database) | `tests/Feature/Domain/{Context}/` | business rules, emitted events, thrown exceptions, persisted state |
| Services, value objects, DTOs, enums | Unit | `tests/Unit/Domain/{Context}/` | pure logic, no database, no container |
| Queries | Feature | `tests/Feature/Domain/{Context}/` | returned data, filters, no N+1 |
| Module controllers, Form Requests, Livewire | Feature | `tests/Feature/Domain/{Context}/{Http,Livewire}/` | routes, authorization, validation, that the right Action is called, response |
| Filament resources, pages, widgets | Feature | `tests/Feature/Filament/{Context}/` | routes, authorization, validation, that the right Action is called, response |
| Cross-module screens (dashboard, layout) | Feature | `tests/Feature/{Livewire,Filament}/` | authorization, validation, that the right Action is called, response |
| Cross-context flows | Feature | `tests/Feature/Domain/` | event chains between contexts |
| Critical user journeys | Browser (Pest browser plugin) | `tests/Browser/` | a few end-to-end smoke paths only |
| Contracts between modules | Contract (Pest dataset over every implementation and fake) | `tests/Feature/Contracts/{Context}/` | documented pre/postconditions, exceptions, events |
| Architecture | Arch | `tests/Unit/ArchitectureTest.php` | module boundaries and conventions |

Most tests are feature tests. Do not test Laravel itself (that a `belongsTo` works, that validation rule `required` works).

## How to write tests

- Write tests with Pest.
- Describe behaviour in the test name: `it('rejects an order when a product is out of stock')`.
- Follow Arrange, Act, Assert, separated by a blank line. One behaviour per test.
- Build data with factories and their states (`OrderFactory::new()->confirmed()->create()`). Check existing states before setting attributes by hand. Add a factory state when the same setup repeats.
- Freeze time with `Carbon::setTestNow()` (or `$this->travelTo()`) whenever behaviour depends on dates, and reset it after.
- Fake the edges, not the domain: `Mail::fake()`, `Notification::fake()`, `Queue::fake()`, `Event::fake([OnlyThisEvent::class])`, `Http::fake()`, and fake implementations of `Contracts` that pass the same contract test as the real one. Never mock the Action under test or Eloquent models.
- Assert outcomes, not implementation: database state (`assertDatabaseHas`), dispatched events, thrown exceptions (`->throws(ProductOutOfStockException::class)`), HTTP status and redirects.
- Tests must be independent and runnable in parallel. No reliance on test order, shared static state or real external services.
- Do not delete or skip existing tests without the user's approval. A red test is a signal, not an obstacle.

## Running tests

- During the loop, run the narrowest set: `php artisan test --compact --filter=testName` or a single file path.
- Before finishing, run the affected directory, then the architecture tests.
- Re-run only the failing tests while fixing them; run the full suite once at the end.

## Coverage and mutation testing

Coverage says which lines ran; mutation testing says whether the tests would notice if they were wrong. Both have minimums enforced in CI.

- **Coverage**: `vendor/bin/pest --coverage --min=80` (needs PCOV or Xdebug). The threshold is a floor for the whole suite, not a target: new code in the domain core (Actions, aggregates, Services, StateMachines) should be close to 100%.
- **Mutation testing**: `vendor/bin/pest --mutate --covered-only --min=70` (mutants on lines no test executes, such as property defaults, are left to the coverage threshold). Pest mutates only code that tests declare they cover, so every test file for a core class declares it at the top:

  ```php
  covers(ConfirmOrderAction::class);
  // or, for tests that exercise a class through other entry points:
  mutates(OrderStateMachine::class);
  ```

- When a mutant survives, add or sharpen an assertion (boundary values, the exact exception, the exact persisted state). Do not delete the `covers()` to make it go away.
- Exclude only code that cannot be meaningfully tested (generated config, framework glue) with `@codeCoverageIgnore` and a one-line reason; never exclude domain logic.
- Thresholds only go up. Raise them when the suite is comfortably above.

## Quality gates (Definition of Done)

A change is done only when Rector, Pint, PHPStan and Pest all pass. Commands, order and rules are in "Quality Tooling".

=== rslanzi/laravel-agents/04-laravel-conventions rules ===

# Laravel and PHP Conventions

## Do things the Laravel way

- After `php artisan make:*`, move domain classes into their context namespace under `app/Domain/{Context}`.
- Validate input with Form Requests in `app/Domain/{Context}/Http/Requests` (controllers) or `validate()` rules (Livewire). Validation rules are arrays, not pipe strings; reusable rules are Rule classes. A Form Request only validates (no `authorize()`: the controller calls `Gate::authorize()`) and exposes a `toData()` method that returns the DTO for the Action. Read input with `input()`, `string()`, `integer()`, never `get()`.
- Authorize with Policies and Gates, never with ad-hoc `if ($user->role === ...)` checks. No code path is "covered" by a missing check.
- Read configuration with `config()`. `env()` is only allowed inside `config/` files.
- Use queues for slow or external work (mail, webhooks, PDFs, third-party APIs). Jobs are idempotent, safe to retry and to run concurrently (or `ShouldBeUnique`), do not depend on order (or use `Bus::chain()`), and delegate writes to Actions.
- Dispatch events with `Event::dispatch(new OrderConfirmed(...))`; event classes are `final` (and `readonly` unless broadcast) and use only the traits they need (no `Dispatchable`).
- Routes: verb first, tuple or invokable syntax (`Route::post('/orders/{order}/confirm', ConfirmOrderController::class)->name(...)`), no `Route::resource`, kebab-case URLs, camelCase parameters and route names (`ordering.orderLines.show`). Always name HTML routes and build URLs with `route()`.
- Controllers are single-action and final, use a singular resource name, extend no base class, and take route parameters first, then the Request, then other dependencies. Redirect with `redirect()->route(...)`. `abort()` always gets a message.
- Policy abilities are camelCase CRUD verbs (`view`, not `show`).
- Use Laravel's HTTP client, Storage, Cache, Mail and Notification facades through their testable fakes; wrap external services behind a `Contract`.
- Do not create new top-level folders, verification scripts or documentation files unless asked.

## PHP style

- Every PHP file starts with `declare(strict_types=1);`.
- Full property, parameter and return types everywhere, closures included (`void`, `never` for methods that always throw). Avoid `mixed`. No PHPDoc on fully typed methods unless it adds a description; use it for generics and array shapes (`@return Collection<int, Order>`), on one line when it fits, with fully qualified class names.
- Classes are `final` by default (Actions, Services, Models, Listeners, Jobs). DTOs and value objects are `readonly`.
- Properties and methods are `private` unless they need wider visibility.
- Early returns, no `else` after `return`.
- `Foo::class`, never class names in strings; `self` inside the class; named constructors (`Money::fromCents()`) when an object has more than one way to be valid; intention-revealing methods instead of generic setters.
- Strings: interpolation with braces (`"Order {$order->id}"`), then `sprintf()`, then concatenation. Casts (`(int)`) instead of `intval()`.
- `assert()` only for states your own code makes impossible; validate external input and throw exceptions for it.
- Dates are immutable (`Date::use(CarbonImmutable::class)` in `AppServiceProvider`). Type against `CarbonInterface`.

## Eloquent

- Use PHP attributes on models where the Laravel version supports them (`#[Fillable([...])]`, `#[Hidden([...])]`) and declare casts in a `casts()` method.
- Always start queries with `Model::query()`; never use static magic like `Model::where()` or `whereEmail()`.
- Document magic with PHPDoc (`@property-read` for relations, `@method` for scopes), set safe defaults in `$attributes`, and move scopes into a custom Builder class once a model has three or more.
- Write models field by field from the DTO in Actions; never fill from `$request->all()`.
- Select the columns you need (`select([...])`) on list and report queries, and eager load relations (`with()`). Enable `Model::preventLazyLoading()` outside production.
- Wrap multi-step writes in `DB::transaction()`; lock rows (`lockForUpdate()`) when concurrent writes can break an invariant.
- Prefer database constraints (foreign keys, unique indexes) as the last line of defence for invariants.
- Migrations are forward-only once deployed: add a new migration instead of editing an old one. Every migration has a `down()`.

## SQL

- Business dates and times (`starts_at`, `due_on`) are `dateTime()`/`date()` columns; `TIMESTAMP` only for record metadata (`timestamps()`, `softDeletes()`): it ends in 2038 and shifts with the connection timezone. Store and read datetimes in UTC.
- Raw SQL keywords and functions in upper case (`SELECT MAX(sent_at)`), always with bindings.

Before writing routes, controllers, Eloquent models, scopes, factories, Artisan commands, events, jobs, Blade views or config files, follow the `laravel-conventions` skill.

## Finite states are enums

- Any column representing a finite set of states (`status`, `priority`, `type`) is a backed enum under `App\Domain\{Context}\Enums`, cast in `casts()`. Never compare raw strings (`=== 'active'`).
- Boolean flags (`is_active`) stay boolean casts.
- Domain enums stay framework-agnostic: an optional `label()` method is fine, UI concerns (colors, icons, Filament `HasLabel`/`HasColor`) live in the presentation layer.
- Allowed transitions between states live in a `StateMachines/` class, not scattered across Actions.

## Filament (only if installed)

- Filament stays in `app/Filament`, organized by context: `Resources/{Context}/`, `Pages/{Context}/`, `Widgets/{Context}/`. They are delivery code: they call Actions for anything with invariants and may use plain CRUD only for reference entities.
- Panel providers live in `app/Providers/Filament`; navigation groups mirror the contexts; dashboards that combine several modules sit at the root of `app/Filament/Pages`.
- Put each chained method of a Filament component on its own line, and leave a blank line between components.
- Build `Select`/`SelectFilter` options from `Enum::cases()`, never hand-typed arrays.

=== rslanzi/laravel-agents/05-architecture-decision-records rules ===

# Architecture Decision Records (ADR)

Significant decisions are recorded as ADRs in `docs/adr/`. This rule is an explicit exception to "only create documentation files if requested": writing the ADR is part of the change, not optional documentation.

## When to write an ADR

Write one, in the same change as the code, when you:

- add, split, merge or rename a bounded context, or move a model between contexts;
- introduce a new cross-context mechanism (a `Contract`, a shared kernel element, an event other contexts depend on) or relax an architecture test;
- change the behavior of an existing `Contract` (stronger precondition, weaker postcondition, new exception, different events);
- add or replace a dependency, an external service or an infrastructure piece (queue driver, cache, search, storage, payment or mail provider);
- choose between real alternatives on persistence, consistency or transactions (e.g. sync vs after-commit events, locking strategy, soft deletes);
- deviate from a rule in these guidelines (the ADR is where the exception is justified);
- make a decision that is costly to reverse or that a future developer would ask "why did we do this?" about.

Do **not** write an ADR for routine work that simply follows the existing rules (a new Action, a new resource, a bug fix). When in doubt, ask the user.

## How

One file per decision in `docs/adr/NNNN-short-title.md`, indexed in `docs/adr/README.md`, in the same change as the code. An ADR you write starts as `Proposed`; only the user marks it `Accepted`, never the agent, and the index in `docs/adr/README.md` shows the same status as the file. Follow the `writing-adrs` skill for numbering, statuses and the template.

=== rslanzi/laravel-agents/06-security rules ===

# Security

## Application defaults

Configure once in `AppServiceProvider` and never bypass elsewhere:

- `DB::prohibitDestructiveCommands(app()->isProduction())`.
- Strong `Password::defaults()` in production (min length, mixed case, numbers, symbols, `uncompromised()`).
- `Model::shouldBeStrict(! app()->isProduction())` (lazy loading, silently discarded attributes, missing attributes).
- HTTPS forced in production (`URL::forceHttps()`), secure and `SameSite` cookies in `config/session.php`.

## Checklist for every change

- **Authorization**: every controller action, Livewire action and Filament resource is covered by a Policy or Gate (`Gate::authorize()` in controllers, never `authorize()` in Form Requests; `$this->authorize()` in Livewire; policies on Filament resources). Test the forbidden case, not only the allowed one. Scope queries to what the user may see (tenant, team, owner), never only hide it in the UI.
- **Never trust ids from the client.** Resolve models through route model binding scoped to the user (`scopeBindings()`, relation-scoped queries) and authorize them.
- **Mass assignment**: list fillable attributes explicitly (allow-list, never `$guarded = []`); never pass `$request->all()` to `create()`/`update()`. Build DTOs from `validated()` data only.
- **Validation**: validate every input, including query parameters, file uploads and webhook payloads. Prefer allow-lists (`Rule::in(Enum::cases())`, `Rule::enum()`). Never build rules from user input (`'unique:users,email,'.$request->id`).
- **Output**: Blade escapes with `{{ }}`; use `{!! !!}` only for HTML cleaned with an HTML purifier, and say why in a comment. Custom Blade directives escape with `e()`. User-supplied links allow only `http`/`https`.
- **CSRF**: every state-changing web route keeps CSRF protection; only API routes (token-authenticated) and signed webhooks are exempt.
- **Raw SQL**: only with bindings (`whereRaw('x = ?', [$value])`), never string interpolation. Column names from user input (`orderBy`, filters) must come from an allow-list.
- **File uploads**: validate type (`mimes`, `mimetypes`) and size, store on a private disk with generated names, serve through an authorized route or temporary signed URLs.
- **Rate limiting**: apply `throttle` to login, registration, password reset, OTP, public forms and public APIs.
- **Signed URLs** for links sent by email or that grant access without login (`URL::temporarySignedRoute()`), and verify them with the `signed` middleware.
- **Webhooks**: verify the provider's signature before processing, and make handlers idempotent.
- **Secrets**: only in `.env`/secret managers, read through `config()`. Never hardcode, never commit, never log.
- **Personal and sensitive data**: collect only what is needed, encrypt sensitive columns with the `encrypted` cast, keep it out of logs, exception context, URLs and analytics.
- **Dependencies**: run `composer audit` and `npm audit` when you add or update packages, and report findings.

=== rslanzi/laravel-agents/07-performance rules ===

# Performance

Measure before optimizing, but never ship the well-known mistakes: N+1 queries (lazy loading fails the tests), unbounded `->get()`/`all()` on tables that grow (paginate or chunk), missing indexes on foreign keys and filtered columns, slow or external work inside the request (queue it), caches without explicit TTL, invalidation and tenant/locale in the key.

Before writing lists, reports, exports, imports, jobs, caching or heavy Livewire/Filament screens, follow the `laravel-performance` skill.

=== rslanzi/laravel-agents/08-errors-and-logging rules ===

# Errors and Logging

## Exceptions

- Business rule violations throw **named domain exceptions** from the module's `Exceptions/` folder (`ProductOutOfStockException`), extending a common base per module or `App\Domain\Shared\Exceptions\DomainException`. Never return `false`/`null` to signal failure, never throw generic `Exception` or `RuntimeException` for business rules.
- Domain exceptions carry a user-safe message (translated with `__()`) and the data needed to explain the failure, never secrets or personal data.
- Map exceptions to HTTP responses in one place, `bootstrap/app.php` `->withExceptions()`:
  - domain exceptions to `422` (or `409` for conflicts) with the safe message, JSON for API requests and a flash/validation error for web;
  - `ModelNotFoundException` to `404`, `AuthorizationException` to `403`, handled by Laravel by default.
- Controllers and Livewire components do not catch domain exceptions just to rethrow or log them. Catch only when you can recover or show a specific message (Livewire: `addError()` or a notification; Filament: `Notification::make()->danger()` and `halt()`).
- Never swallow exceptions (`catch (Throwable) {}`). If you really must continue, `report($e)` and explain why in a comment.
- External services: wrap their client errors in a module exception (`PaymentGatewayUnavailableException`) at the `Contract` implementation, so the core never depends on vendor exception classes. Use timeouts and retries (`Http::timeout()->retry()`) on every outbound call.
- Use `report()` for errors you handle but want to know about, `abort()`/`abort_if()` only in the delivery layer, never in the core.

## Logging

- Log through the `Log` facade with a short, constant message and structured context: `Log::warning('Payment webhook rejected', ['provider' => 'stripe', 'reason' => $reason, 'order_id' => $id])`. Do not interpolate values into the message.
- Choose the level deliberately: `debug` for diagnostic detail, `info` for business events worth tracing, `warning` for recoverable anomalies, `error` for failures that need attention, `critical` and above for outages.
- Add shared context once (`Log::withContext()` or `Context::add()` in middleware/jobs: request id, user id, tenant) instead of repeating it on every line.
- Never log passwords, tokens, API keys, full card data, sensitive personal data (health, financial, biometric) or whole request payloads. Log ids, not records.
- Use a dedicated channel for noisy integrations (`Log::channel('payments')`) when it helps operations.
- Business audit trails (who changed what) are domain data stored by an Action in the database, not log lines.

## Testing errors

- Test every domain exception path (`->throws(SomeException::class)`), and that the delivery layer turns it into the right status code or message.
- Use `Exceptions::fake()` / `Exceptions::assertReported()` to verify that handled errors are reported, and `Log::spy()` only when the log line itself is a requirement.

=== rslanzi/laravel-agents/09-quality-tooling rules ===

# Quality Tooling

Four tools guard every change. They are not optional and they are not negotiable: if one fails, the work is not done.

| Tool | Role | Config |
| --- | --- | --- |
| **Rector** (+ `driftingly/rector-laravel`) | automated refactors: modern PHP, type declarations, dead code, early returns, Laravel idioms | `rector.php` |
| **Pint** | code style (Laravel preset + project rules) | `pint.json` |
| **PHPStan** (Larastan) | static analysis and type safety | `phpstan.neon` |
| **Pest** | unit, feature, browser and architecture tests | `tests/Pest.php`, `phpunit.xml` |

## Order and commands

Run them in this order, because each step can change what the next one sees:

1. **Rector** rewrites code: `vendor/bin/rector process` (only on the files you touched when the project is large: `vendor/bin/rector process app/Domain/Ordering`).
2. **Pint** formats the result: `vendor/bin/pint --dirty --format agent`.
3. **PHPStan** checks types: `vendor/bin/phpstan analyse --memory-limit=2G`.
4. **Pest** runs the tests: during the TDD loop the narrowest filter, at the end the affected folders plus `tests/Unit/ArchitectureTest.php`, and the full suite with `--parallel` before handing over.

Prefer the composer scripts when they exist:

- `composer fix`: Rector, Pint, PHPStan, tests (use it before finishing a task);
- `composer check`: the same checks in read-only mode (`--dry-run`, `--test`) with the coverage threshold, plus `composer audit`: exactly what the CI `quality` job runs;
- `composer test:mutate`: mutation testing with its minimum score, run by a separate CI job on pull requests (locally, on the module you changed: `vendor/bin/pest --mutate --parallel tests/Feature/Domain/Ordering`);
- `composer types:check`, `composer test:arch`, `composer test:coverage`, `composer test:all` for single steps.

## Continuous integration

`.github/workflows/ci.yml` has two jobs. `quality` runs `composer check` on every pull request and on `main`, on the lowest PHP version `composer.json` allows and on the latest stable PHP; `mutation` runs `composer test:mutate` on pull requests. Code must run on every PHP version in that range: do not use a newer language feature than the lowest version allows (Rector reads the constraint from `composer.json`). A PR is mergeable only when both are green; make them required status checks in the repository's branch protection.

## Rules

- **Never silence a tool to get green.** No `@phpstan-ignore`, no new `ignoreErrors` entries, no new baseline lines, no lowering the PHPStan level, no `skip()` / `todo()` on failing tests, no excluding paths from Rector or Pint. If you think a finding is a false positive, explain it and ask the user.
- **The PHPStan baseline only shrinks.** When you touch a file with baseline entries, fix them and regenerate the baseline.
- **The PHPStan level only goes up.** Target 8+ on new projects; on existing ones raise it when the codebase is clean at the current level.
- **Do not fight Rector.** If a Rector rule produces code you disagree with, report it; skip a rule in `rector.php` only with the user's approval and an ADR if it is a lasting choice.
- **Read the tool's output, fix the cause.** A PHPStan error about `mixed` or a possibly-null value is usually a missing type, a missing guard or a wrong PHPDoc generic, not a reason for a cast.
- **Keep tests fast.** In-memory SQLite (or a dedicated test database), `QUEUE_CONNECTION=sync`, `CACHE_STORE=array`, `MAIL_MAILER=array`, low `BCRYPT_ROUNDS` in `phpunit.xml`. Tests must pass with `--parallel`.
- **CI runs the same commands.** What passes locally with `composer check` must pass in CI; do not add CI-only exceptions.

When PHPStan reports errors, follow the `fixing-phpstan-errors` skill.

=== rslanzi/laravel-agents/10-git-commits-and-prs rules ===

# Git: Commits and Pull Requests

## Authorship: the work is the developer's

Commits and pull requests are authored by the developer who runs the agent, never by the agent.

- Use the git identity already configured on the machine. Never run `git config user.name` / `user.email`, never pass `--author`.
- Do **not** add `Co-Authored-By:` trailers, "Generated with ..." / "Generated by ..." footers, agent names, model names, session links or emoji signatures to commit messages, PR titles, PR descriptions, code comments or review comments.
- Do not mention the agent in changelogs, ADRs or documentation as an author.
- Commit, push or open a PR only when the user asked for it.

## Commits: Conventional Commits

Format: `type(scope): subject`

- **type**: `feat`, `fix`, `refactor`, `style`, `test`, `docs`, `perf`, `build`, `ci`, `chore`, `revert`. Use `feat!` / `fix!` or a `BREAKING CHANGE:` footer for breaking changes.
- **scope**: the bounded context in kebab-case (`ordering`, `billing`), or `deps`, `ci`, `arch` for cross-cutting changes.
- **subject**: imperative, lower case, no final period, max ~72 characters: `feat(ordering): allow partial shipment of confirmed orders`.
- **body** (optional): why the change was made and what it affects, wrapped at 72 columns. Reference the ADR (`Refs: ADR-0007`) and the issue (`Closes #123`).
- One logical change per commit. Tests go in the same commit as the code they cover. Formatting-only or Rector-only changes go in a separate `style:`/`refactor:` commit when they touch unrelated files.
- Never commit generated files, `.env`, `vendor/`, `node_modules/`, coverage reports or local tool caches.

## Branches

`type/short-description`, e.g. `feat/ordering-partial-shipment`, `fix/billing-rounding`. Branch from the default branch, rebase on it before opening the PR, never rewrite history that others have pulled.

## Pull requests

- **Small and focused**: one feature, fix or refactor per PR. Aim for under ~400 changed lines excluding tests and generated files; split larger work into a sequence of PRs (e.g. migration and model first, then Actions, then UI).
- **Title**: same format as a Conventional Commit (it becomes the squash commit message).
- **Description**: fill the repository's PR template (`.github/pull_request_template.md`): what, why, how to test, ADR, checklist. No agent attribution (see above).
- **Green before review**: `composer check` passes locally and CI is green. Do not ask for review on a red PR.
- **Self-review the diff** before opening: no debug code (`dd`, `dump`, `ray`, `logger()` left behind), no commented-out code, no unrelated changes.
- Answer review comments with a fix commit or an explanation; do not resolve threads you did not address.

=== rslanzi/laravel-agents/11-safe-migrations rules ===

# Safe Database Migrations

Every migration must be safe on a live database while the previous release is still serving requests.

- Never edit a migration that has run in a shared environment: write a new one.
- Nothing destructive without the user's explicit confirmation: dropping or renaming tables or columns, changing or narrowing a type, `NOT NULL` without a default, deleting or rewriting data.
- Breaking schema changes follow expand, migrate, contract across separate releases; backfills run chunked and idempotent outside the schema migration.
- Never run `migrate:fresh`, `migrate:rollback`, `migrate:reset` or `db:wipe` against anything but a local or test database.

Before writing or changing a migration, follow the `safe-migrations` skill: it has the step-by-step patterns, large-table rules and the PR checklist.

=== rslanzi/laravel-agents/12-api-conventions rules ===

# API Conventions

JSON APIs live in the module's `Routes/api.php` (loaded with the `api` middleware and the `/api` prefix) and are versioned (`/api/v1/...`). Requests go through a Form Request that builds a DTO; responses are always Eloquent API Resources; errors use one format with a stable `code`. A breaking change needs a new version.

Before adding or changing an endpoint, follow the `api-conventions` skill: it has the routing, response, pagination, error and testing rules. Follow existing project conventions if an API already exists.

=== rslanzi/laravel-agents/13-localization rules ===

# Localization

No user-facing text is hardcoded. Every string is written in English and wrapped in `__()` (or `trans_choice()`), with its translation added to every `lang/{locale}.json` in the same change. Use placeholders, never concatenation. Machine codes (API `code`, enum values, permission names, log messages) are not translated. `tests/Unit/TranslationsTest.php` fails when a key is missing.

Follow the `localization` skill when you add or change user-facing text.

=== rslanzi/laravel-agents/14-documentation rules ===

# Documentation

Documentation lives next to the code and changes **in the same pull request** as the code it describes. These files are an explicit exception to "only create documentation files if requested":

- `CHANGELOG.md`: add a line to `## [Unreleased]` for every change users, operators or other developers notice, under Added, Changed, Deprecated, Removed, Fixed or Security. Write what changed for them, not which files moved. Internal refactors and test-only changes get no entry.
- `app/Domain/{Context}/README.md`: every module has one, the first file to read before touching the module. Create it with the module; update it when a public element in its template is added, changed or removed.
- `docs/architecture.md`: update the module map when a module, a cross-module event or contract, or an external service is added or removed.
- `docs/adr/`: a new ADR for each significant decision (see "Architecture Decision Records").

Keep each one short. Link ADRs instead of repeating their reasoning, and never name the agent as an author.

Follow the `project-documentation` skill for the changelog and architecture map, and the `module-readme` skill for module READMEs.

</laravel-boost-guidelines>
