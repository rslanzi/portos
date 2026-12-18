# Notifications

Email a operatori e richiedenti in reazione agli eventi di `Tickets`.

| Evento | Destinatario |
| --- | --- |
| `TicketOpened` | operatori del prodotto |
| `CustomerReplied` | assegnatario, altrimenti operatori del prodotto |
| `TicketAssigned` | nuovo assegnatario, se diverso da chi assegna |
| `AgentReplied` | richiedente |

- Una consegna per evento e destinatario (`notification_deliveries`), senza indirizzi né contenuti.
- Accesso, stato dell'utente e indirizzo si verificano all'invio; altrimenti `skipped`.
- Le email riportano solo il riferimento del ticket. Le note interne non generano email al cliente.

Decisione: [ADR-0006](../../../docs/adr/0006-notifiche-audit-e-scansione.md).
