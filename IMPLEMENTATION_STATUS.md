# Implementation status

Last updated: 2026-12-20.

## Done

- Phase 1, foundations: workspaces, products, installations, customers, roles, credentials, seeds, operator sign-in.
- Phase 2, server-side end-to-end tickets: API v1, workflow, messages, events, idempotency, attachments, automatic closing, operator policies.
- Phase 3, back office: dashboard, inbox, detail, notes, attachments, assignment, configuration, credentials.
- Phase 4: package `rslanzi/portos-sdk` in `../portos-sdk` (widget, client, resolvers, guide). Contract checked by hand against the Hub.
- Phase 5: notifications, ClamAV scanning (tried with the EICAR file), MFA, audit, operational commands, CI with MySQL, runbook, database restore tried locally.

## Known limitations

- Local pilot on an external management application (2026-12-19, branch `feat/support-widget`): opening, replying, attachments and isolation between tenants tried; not published and not in CI.
- Demo application and browser test only local: results in `docs/runbook.md`.
- The back office is named Portos; the email sender still uses `APP_NAME`. Trademark not checked yet.
- Phase 5 gate not closed: pilot release not approved, checklist in `docs/runbook.md`.
- CI updated but never run. No automated deployment.
- Restore tried only locally; encrypted backups not tried. Latency and 5xx not monitored.
- Settings cover only time zone and date format; no platform administrator. Operators of several workspaces see dates as in the first one they joined.
- Notifications go to all operators of the product, not only the department; no preference to turn them off.
- Audit entries and deliveries have no retention limit.
- SDK: `v0.1.0` on Packagist; CI workflow added but never run (GitHub Actions blocked by account billing); no Rector or coverage; unread counter limited to the 25 most recent tickets; no links to guides.
- List inbox and separate detail page, not the two-pane inbox of the plan.
- Categories and installations are managed inside the product, with no menu entry of their own.
- Removing an operator leaves their tickets assigned to them.
- A newly issued credential goes through the session to be shown once.
- Concurrency tried with parallel processes at Action level on local MySQL (`tests/Concurrency`), not with parallel HTTP requests.

## Next steps

- Close the go-live checklist (`docs/runbook.md`).

## Decisions

See [docs/adr](docs/adr/README.md). ADR-0003 and later, except accepted ones, await acceptance.
