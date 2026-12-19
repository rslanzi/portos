# Stato di avanzamento

Ultimo aggiornamento: 2026-12-18.

## Completato

- Fase 1, fondazioni: workspace, prodotti, installazioni, clienti, ruoli, credenziali, seed, login operatore.
- Fase 2, ticket end-to-end lato server: API v1, workflow, messaggi, eventi, idempotenza, allegati, chiusura automatica, policy operatore.

- Fase 3, back office: dashboard, inbox, dettaglio, note, allegati, assegnazioni, configurazione, credenziali.
- Fase 4: package `rslanzi/saas-support-sdk` in `../support-sdk` (widget, client, resolver, guida). Contratto verificato a mano contro l'Hub.
- Fase 5: notifiche, scansione ClamAV (provata con file EICAR), MFA, audit, comandi operativi, CI con MySQL, runbook, restore del database provato in locale.

## Limiti noti

- Pilota locale su un gestionale esterno (2026-12-19, branch `feat/support-widget`): apertura, risposta, allegati e isolamento tra tenant provati; non pubblicato né in CI.
- Gestionale demo e prova da browser solo in locale: esito in `docs/runbook.md`.
- Il back office si chiama Portos; il mittente delle email usa ancora `APP_NAME`. Marchio non ancora verificato.
- Gate di fase 5 non chiuso: rilascio pilota non approvato, checklist in `docs/runbook.md`.
- CI aggiornata ma non eseguita. Nessuna procedura di deploy automatica.
- Restore provato solo in locale; backup cifrati non provati. Latenza e 5xx non monitorati.
- Nessuna schermata Impostazioni, nessun amministratore di piattaforma.
- Notifiche per tutti gli operatori del prodotto, non solo del reparto; nessuna preferenza per disattivarle.
- Audit e consegne senza scadenza di conservazione.
- SDK: nessuna CI, Rector o coverage; contatore non letti sui soli 25 ticket più recenti; nessun link alle guide.
- Inbox a elenco e pagina di dettaglio, non a due colonne come nel piano.
- Categorie e installazioni si gestiscono dentro il prodotto, senza voce di menu propria.
- Rimuovendo un operatore, i suoi ticket restano assegnati a lui.
- La credenziale appena emessa passa dalla sessione per essere mostrata una volta.
- Concorrenza non provata con richieste parallele.

## Prossimi passi

- Chiudere la checklist di go-live (`docs/runbook.md`).

## Decisioni

Vedi [docs/adr](docs/adr/README.md). ADR-0003 e ADR-0004 in attesa di accettazione.
