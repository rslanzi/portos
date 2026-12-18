# Stato di avanzamento

Ultimo aggiornamento: 2026-12-18.

## Completato

- Fase 1, fondazioni: workspace, prodotti, installazioni, clienti, ruoli, credenziali, seed, login operatore.
- Fase 2, ticket end-to-end lato server: API v1, workflow, messaggi, eventi, idempotenza, allegati, chiusura automatica, policy operatore.

- Fase 3, back office: dashboard, inbox, dettaglio, note, allegati, assegnazioni, configurazione, credenziali.
- Fase 4: package `rslanzi/saas-support-sdk` in `../support-sdk` (widget, client, resolver, guida). Contratto verificato a mano contro l'Hub.

## Limiti noti

- Back office e widget provati con test automatici, non in un browser.
- SDK: nessuna CI, Rector o coverage; contatore non letti sui soli 25 ticket più recenti; nessun link alle guide.
- Inbox a elenco e pagina di dettaglio, non a due colonne come nel piano.
- Categorie e installazioni si gestiscono dentro il prodotto, senza voce di menu propria.
- Nessuna schermata Audit né Impostazioni.
- Nessun modo da interfaccia per creare workspace e primo amministratore (solo seed, non per la produzione).
- Rimuovendo un operatore, i suoi ticket restano assegnati a lui.
- La credenziale appena emessa passa dalla sessione per essere mostrata una volta.
- Nessuna notifica e nessun evento di dominio.
- Nessuno scanner allegati: in produzione i download sono bloccati.
- MFA, audit, amministratore di piattaforma non implementati.
- Concorrenza non provata con richieste parallele.
- La CI non ha un servizio MySQL e fallirà finché non viene aggiornata (`.github/workflows/ci.yml`).

## Prossimi passi

- Provare il widget nel browser dentro un SaaS reale.
- Fase 5: notifiche, audit, hardening.

## Decisioni

Vedi [docs/adr](docs/adr/README.md). ADR-0003 e ADR-0004 in attesa di accettazione.
