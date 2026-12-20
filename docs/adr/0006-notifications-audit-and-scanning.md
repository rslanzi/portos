# ADR-0006: Event-driven notifications, cross-cutting audit, second factor and attachment scanning

- Status: Accepted
- Date: 2026-12-18
- Deciders: Riccardo Slanzi
- Context(s): Notifications, Audit, Tickets, Workspaces

## Context

The system requires requires email, a log of sensitive actions, MFA and anti-malware checks before the system goes to production.

## Decision

- `Tickets` publishes domain events after commit (`TicketOpened`, `CustomerReplied`, `AgentReplied` for public replies only, `TicketAssigned`). `Notifications` listens on the queue and records a single delivery per event and recipient; access and address are checked at send time. Emails contain no subject, messages or attachments.
- `Audit` is called directly by the other modules, inside their transaction, and depends on none of them. Who may read it is defined by `AuditScopeContract`, implemented by `Workspaces`. Entries are never changed or deleted by the application.
- MFA with Filament's authenticator app, mandatory in production. The panel always declares it required and the `EnsureOperatorHasSecondFactor` middleware reads the configuration on every request.
- Scanning behind `AttachmentScannerContract`: `ClamAvScanner` (`clamav` service) or, without configuration, no verdict. A file without a verdict cannot be downloaded in production.

## Alternatives considered

- **Emails sent by `Tickets` Actions**: fewer classes, but couples workflow and delivery.
- **Audit through events**: written outside the transaction, can lose entries.
- **MySQL triggers for immutability**: need extra database privileges.
- **External scanner**: would send customer files to third parties.

## Consequences

- Positive: decoupled notifications without duplicates; audit entry in the same transaction as the action.
- Negative: worker and scheduler must always run; ClamAV needs 1-2 GB of RAM. Audit immutability holds for the application, not for whoever has database access.
- Follow-ups: decide retention for audit entries and deliveries.
