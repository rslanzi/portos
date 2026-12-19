# Audit

Append-only log: sign-ins, operators, credentials, configuration, customers, operator downloads, infected files.

- Entry point: `RecordAuditAction`, called by the other modules inside their transaction.
- Holds only identifiers and enum values, never names, addresses or content.
- Required contract: `AuditScopeContract` (which workspaces a user may read), implemented by `Workspaces`.
- Depends on no other module.
- Back office: `AuditEntryResource`, read-only, workspace administrators.

Decision: [ADR-0006](../../../docs/adr/0006-notifications-audit-and-scanning.md).
