# Tickets

Ticket life cycle: conversation, attachments, history, read receipts, idempotency. Owns no products or identities.

## Language

- **Requester**: the external identity that opened the ticket.
- **Company contact**: a user of the same tenant allowed by the SaaS to read shared tickets (`visibility=tenant`).
- **Upload**: an attachment not yet linked to a message; expires after 24 hours.

## Invariants

- Transitions only in `TicketStateMachine`; a `closed` ticket cannot change.
- The customer cannot write on `resolved` or `closed`; a `resolved` ticket is reopened only explicitly.
- `reference` is sequential per workspace.
- Internal notes and their attachments never reach the customer.
- Every customer read starts from `CustomerTickets`.

## Use cases

- Customer: `CreateTicketAction`, `PostCustomerMessageAction`, `ReopenTicketAction`, `StoreUploadAction`, `MarkTicketReadAction`.
- Operator (the caller authorises with `TicketPolicy`): `PostAgentMessageAction`, `ChangeTicketStateAction`, `ChangeTicketPriorityAction`, `AssignTicketAction`.
- System: `CloseResolvedTicketsAction` (7 days without activity), `PurgeExpiredDataAction`; hourly jobs.

## Attachments

`AttachmentScannerContract`: a `clean` or `infected` verdict, or `ScannerUnavailableException` and the file stays `pending`. Implementations `ClamAvScanner` and `UnavailableScanner`; `ScanPendingAttachmentsJob` retries every 5 minutes. An infected file is deleted.

Events for other modules: `TicketOpened`, `CustomerReplied`, `AgentReplied`, `TicketAssigned`, after commit.

## Back office

`TicketResource` (inbox with `TicketQueue` queues and detail), `TicketStats` and `NeedsAttention` in `app/Filament`. Lists start from `OperatorTickets` (`inQueue`, `needingAction`); `TakeChargeAction` assigns and starts the work. Operator downloads: `back-office/attachments/{attachment}/download`.

## Events

Ticket history is stored in `ticket_events`.

## Entry points

API `/api/v1`: [contract](../../../docs/openapi.yaml).

## Decisions

- [ADR-0004](../../../docs/adr/0004-widget-api-contract.md)
