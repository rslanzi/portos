# Notifications

Emails to operators and requesters in reaction to `Tickets` events.

| Event | Recipient |
| --- | --- |
| `TicketOpened` | the product's operators |
| `CustomerReplied` | the assignee, otherwise the product's operators |
| `TicketAssigned` | the new assignee, when different from who assigns |
| `AgentReplied` | the requester |

- One delivery per event and recipient (`notification_deliveries`), with no addresses or content.
- Access, user status and address are checked at send time; otherwise `skipped`.
- Emails carry only the ticket reference. Internal notes never email the customer.

Decision: [ADR-0006](../../../docs/adr/0006-notifications-audit-and-scanning.md).
