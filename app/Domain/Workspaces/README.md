# Workspaces

Organisations that provide support, with operators, roles and departments. Owns no products or customers.

## Language

- **Workspace**: a support organisation, not the SaaS's customer company.
- **Member**: an operator (`App\Models\User`) with a role: `agent`, `department_manager`, `admin`.
- **Department**: a work queue of the workspace.

## Invariants

- A user has one role per workspace.
- A department contains only members of its workspace (database constraint).
- Memberships of inactive workspaces grant nothing, back office access included.

## Use cases

- `AddOperatorAction`, `ChangeOperatorRoleAction`, `RemoveOperatorAction`, `SaveDepartmentAction`.
- A workspace always keeps at least one administrator.
- `CreateWorkspaceAction` (`support:create-workspace`), `ResetMultiFactorAction` (`support:reset-mfa`), `RecordSignInAction`.
- Provides `AuditScopeContract` to `Audit`.

## Back office

`OperatorResource`, `DepartmentResource` and the `Settings` page, admins only.

## Display settings

`workspaces.settings` holds `timezone` and `date_format` (`DateFormat`), written by `SaveWorkspaceSettingsAction` and read through `WorkspaceDisplaySettings`, with `APP_DISPLAY_TIMEZONE` and day/month/year as defaults.

## Access

- `WorkspaceMemberships`: a user's valid memberships and role.
- `WorkspacePolicy`, `DepartmentPolicy`: members read, admins edit.

## Decisions

- [ADR-0001](../../../docs/adr/0001-bounded-context-map.md)
