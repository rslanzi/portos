# Workspaces

Organizzazioni che erogano l'assistenza, con operatori, ruoli e reparti. Non possiede prodotti né clienti.

## Linguaggio

- **Workspace**: organizzazione di assistenza, non l'azienda cliente del SaaS.
- **Membro**: operatore (`App\Models\User`) con un ruolo: `agent`, `department_manager`, `admin`.
- **Reparto**: coda di lavoro del workspace.

## Invarianti

- Un utente ha un solo ruolo per workspace.
- Un reparto contiene solo membri del suo workspace (vincolo di database).
- Le membership di workspace inattivi non concedono nulla, incluso l'accesso al back office.

## Use case

- `AddOperatorAction`, `ChangeOperatorRoleAction`, `RemoveOperatorAction`, `SaveDepartmentAction`.
- Un workspace conserva sempre almeno un amministratore.

- `CreateWorkspaceAction` (`support:create-workspace`), `ResetMultiFactorAction` (`support:reset-mfa`), `RecordSignInAction`.
- Fornisce `AuditScopeContract` ad `Audit`.

## Back office

`OperatorResource` e `DepartmentResource`, solo admin.

## Accesso

- `WorkspaceMemberships`: membership valide e ruolo di un utente.
- `WorkspacePolicy`, `DepartmentPolicy`: lettura ai membri, modifica agli admin.

## Decisioni

- [ADR-0001](../../../docs/adr/0001-mappa-dei-bounded-context.md)
