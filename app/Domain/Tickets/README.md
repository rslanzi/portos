# Tickets

Ciclo di vita del ticket: conversazione, allegati, storico, letture, idempotenza. Non possiede prodotti né identità.

## Linguaggio

- **Requester**: identità esterna che ha aperto il ticket.
- **Referente**: utente dello stesso tenant autorizzato dal SaaS a leggere i ticket condivisi (`visibility=tenant`).
- **Upload**: allegato non ancora legato a un messaggio; scade dopo 24 ore.

## Invarianti

- Transizioni solo in `TicketStateMachine`; un ticket `closed` non si modifica.
- Il cliente non scrive su `resolved` o `closed`; un `resolved` si riapre solo esplicitamente.
- `reference` progressiva per workspace.
- Note interne e loro allegati non escono verso il cliente.
- Ogni lettura cliente parte da `CustomerTickets`.

## Use case

- Cliente: `CreateTicketAction`, `PostCustomerMessageAction`, `ReopenTicketAction`, `StoreUploadAction`, `MarkTicketReadAction`.
- Operatore (il chiamante autorizza con `TicketPolicy`): `PostAgentMessageAction`, `ChangeTicketStateAction`, `ChangeTicketPriorityAction`, `AssignTicketAction`.
- Sistema: `CloseResolvedTicketsAction` (7 giorni senza azioni), `PurgeExpiredDataAction`; job orari.

## Allegati

`AttachmentScannerContract`: verdetto `clean` o `infected`, oppure `ScannerUnavailableException` e il file resta `pending`. Implementazioni `ClamAvScanner` e `UnavailableScanner`; `ScanPendingAttachmentsJob` riprova ogni 5 minuti. Un file infetto viene cancellato.

Eventi per gli altri moduli: `TicketOpened`, `CustomerReplied`, `AgentReplied`, `TicketAssigned`, dopo il commit.

## Back office

`TicketResource` (inbox a code `TicketQueue` e dettaglio), `TicketStats` e `NeedsAttention` in `app/Filament`. Gli elenchi partono da `OperatorTickets` (`inQueue`, `needingAction`); `TakeChargeAction` assegna e avvia la lavorazione. Download operatori: `back-office/attachments/{attachment}/download`.

## Eventi

Nessun evento di dominio: arriveranno con `Notifications`. Lo storico è in `ticket_events`.

## Ingressi

API `/api/v1`: [contratto](../../../docs/openapi.yaml).

## Decisioni

- [ADR-0004](../../../docs/adr/0004-contratto-api-widget.md)
