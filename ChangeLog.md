# CHANGELOG MODULE DOLITRACE FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## 1.13.0 (in sviluppo)

- Il modulo Progetti di Dolibarr non è più obbligatorio: si può spegnere e la riattivazione di doliTrace non lo riaccende. Con Progetti attivo la convalida di un Piano di produzione crea ancora il suo progetto; senza, il piano si convalida senza progetto (messaggio informativo nel log, non più di avviso).
- Grafica come la pagina Contatti, con lo stile della suite di doliFarm: elenco dei Piani di produzione con intestazione, bottone "+ Nuovo piano di produzione", ricerca (anche coltura, appezzamento, azienda) e chip dello stato, come gli elenchi Raccolte, Operazioni colturali e Registro trattamenti e fertilizzazioni (ricerca anche per azienda, piano e prodotto); dashboard con intestazione, "+ Nuova registrazione" e riquadri uniformi. Stessa intestazione per Registrazioni da controllare, Nuova registrazione, Registri bio e Ispezioni bio (filtri azienda e anno in un riquadro); Registrazioni da controllare e Registri bio non escono più dalla larghezza dello schermo.

**Riattivare doliTrace** (nuova tabella `llx_dolitrace_cropplan_need`).

- Fabbisogno di mezzi tecnici nel piano di produzione: nuova scheda "Fabbisogno" (`dolitracecropplan_needs.php`) con prodotto, dose per ettaro (unità a scelta, vuota = unità del prodotto), passaggi, superficie (vuota = appezzamento) e nota; il totale è dose × passaggi × superficie. Sotto, per prodotto: fabbisogno, già usato (trattamenti e fertilizzazioni del piano in proporzione agli ettari trattati, operazioni con prodotto), in bozza, ancora da usare. Avvisi per agrofarmaci revocati, sospesi o con autorizzazione scaduta (catalogo di doliFarm).
- Disponibilità del fabbisogno: nella scheda Fabbisogno le colonne "In magazzino" (magazzino dei mezzi tecnici del fascicolo dell'azienda e sotto-magazzini; senza, tutti i magazzini) e "Mancante" (ancora da usare di tutti i piani in corso dell'azienda meno la giacenza), con "Riordina" verso il rifornimento di Dolibarr; nella scheda del piano la riga "Fabbisogno" con il numero di prodotti e di quelli mancanti.
- Dashboard del Quaderno di campagna: nuovo riquadro "Magazzino della stagione" per i piani in corso (dell'azienda scelta) con i mezzi tecnici mancanti in magazzino (prodotto, piani che lo usano, mancante, fabbisogno e giacenza, "Riordina"), i raccolti ancora da fare (prodotto, piano, quantità, data di fine) e i piani senza prodotto raccolto; con doliDesk il collegamento porta a Scorte e lotti.
- Giacenza prevista e copia del fabbisogno seguono la regola di visibilità di doliFarm (solo aziende gestite; per i commerciali, le loro aziende).
- Un piano nuovo copia il fabbisogno dell'ultimo piano con la stessa coltura (prima della stessa azienda, poi delle altre) e lo segnala; "Copia da un altro piano" aggiunge o sostituisce le righe; la copia di un piano copia anche il fabbisogno; eliminando il piano si eliminano le righe.
- Giacenza prevista (`lib/dolitrace_forecast.lib.php`, sola lettura): raccolti ancora da fare dei piani di produzione validati (stima meno raccolte validate, nell'unità del prodotto; prodotto del piano o, se manca, dell'ultima raccolta) prodotti di trattamenti e operazioni in bozza e fabbisogno ancora da usare dei piani in corso (uscita). La usa la colonna "Prevista" di Scorte e lotti di doliDesk (hook di doliFarm); pronta per la dashboard di doliTrace.
- Scheda del piano di produzione: riga "Ancora da raccogliere" (stima meno raccolto finora) e avviso se un piano validato con resa stimata non ha il prodotto raccolto (la resa non entra nella giacenza prevista).

## 1.12.1 (2026-12-03)

Da installare con doliFarm 1.16.2 e doliField 0.4.3. Nessuna riattivazione, nessuna modifica al database.

- Traduzione in spagnolo (`langs/es_ES/dolitrace.lang`), con le stesse chiavi dell'italiano. Nessuna riattivazione.
- App di campo 1.8.0: testi in spagnolo (telefono in spagnolo); il server risponde in spagnolo (`ajax/pwa.php`, lingua `es`).

## 1.12.0 (2026-12-03)

Interfaccia: quaderno di campagna. Da installare con doliFarm 1.16.1 (doliField 0.4.2 invariato). **Riattivare doliTrace** (menu cambiato), nessuna modifica al database.

Menu del quaderno di campagna:

- Sotto "Operazioni colturali": Tutte, Trattamenti, Fertilizzazioni, Altre operazioni, Raccolte, Da controllare. Sono lo stesso elenco del quaderno con il filtro del tipo; la voce Raccolte non è più a parte.
- "Registro trattamenti e fertilizzazioni" è una voce a sé, dopo Operazioni colturali: apre la pagina del registro (stampa PDF, esportazione CSV e JSON per azienda e periodo, prima "Esporta registro trattamenti").
- Negli elenchi niente più riquadro di stampa del registro: nella barra del titolo il pulsante "Stampa il registro" apre la pagina del registro con l'azienda e il periodo dei filtri.
- Nel filtro del tipo i gruppi si chiamano "Altre operazioni" e "Trattamenti e fertilizzazioni"; tra gli elenchi con tutte le colonne "Trattamenti e fertilizzazioni".

Interfaccia: pagina principale di doliTrace (`dolitraceindex.php`).

- Titolo al singolare con una sola azienda ("Quaderno di campagna (QdC)"), al plurale con le aziende associate (modalità più aziende di doliFarm).
- Riquadro "Da fare": la colonna Azienda solo con più aziende; con una sola azienda la tabella non allarga più la pagina oltre il menu in alto.
- Il riquadro si chiama "Da attenzionare"; il grande pulsante in fondo "Tutte le registrazioni da controllare" diventa un piccolo collegamento "Vedi tutte (n)" in alto a destra; tolta la colonna Tipo (lo dicono l'icona e il suggerimento del riferimento).
- Anche i riquadri Piani di produzione, Raccolte e Operazioni colturali hanno il collegamento "Vedi tutti/tutte" in alto a destra al posto del pulsante in fondo. Operazioni colturali: il tipo sotto il riferimento, la tabella non esce più dal riquadro.

Interfaccia: elenco del quaderno di campagna (`dolitrace_notebook.php`).

- Niente colonna Tipo: l'icona del riferimento dice operazione, registro o raccolta; il tipo di operazione o di registrazione in piccolo sotto il riferimento (per le raccolte basta l'icona).
- Ora in piccolo sotto la data; colonne di testo più strette (il testo intero passando sopra).
- Filtro Periodo compatto: icona del calendario e due date con "Dal" e "Al" al posto dell'etichetta.
- La tabella non allarga più la pagina oltre il menu in alto.
- Titolo "Quaderno di campagna - " seguito dalla voce del menu: Operazioni colturali (tutte), Trattamenti, Fertilizzazioni, Trattamenti e fertilizzazioni, Altre operazioni, Raccolte.

## 1.11.0 (2026-12-03)

Da installare con doliFarm 1.16.0 (icone del menu, pagina dell'importazione del fascicolo). Nessuna modifica al database.

Menu del quaderno di campagna. **Riattivare doliTrace** (voci del menu).

- Menu del quaderno: "Operazioni colturali" apre la scelta di cosa registrare (`dolitrace_new.php`), con sotto "Elenco" (tutte le registrazioni), "Registro trattamenti e fertilizzazioni" e "Da controllare"; poi "Raccolte", "Piani di produzione", "Biologico", "Tracciabilità". Tolte dal menu "Nuova registrazione", la sottovoce "Operazioni colturali" (stessa pagina dell'elenco), "Importa da file" ed "Esporta il registro".
- Elenco del quaderno: pulsanti "Esporta il registro" e "Importa da file" accanto a "Nuova registrazione" (secondo i permessi di prima).
- Chi può solo leggere le registrazioni, aprendo "Operazioni colturali", arriva all'elenco invece di un accesso negato.
- Corretto: il cestino nel riquadro Documenti delle schede (piano di produzione, operazione, trattamento, raccolta) dava "Impossibile rimuovere il file ''": il percorso del file era raddoppiato.
- Piano di produzione senza fascicolo: il collegamento "Importa il fascicolo" apre la pagina dell'importazione di doliFarm (dalla prossima versione di doliFarm).

## 1.10.3 (2026-12-03)

- Il riquadro "Meteo degli appezzamenti in coltivazione" passa dal quaderno di campagna alla pagina principale di doliTrace (`dolitraceindex.php`), sotto "Da fare": appezzamenti dei piani di produzione in corso delle aziende visibili (o dell'azienda scelta), al massimo 30. Nessuna riattivazione.

## 1.10.2 (2026-12-03)

Meteo per appezzamento nel quaderno e nel piano di produzione. Nessuna riattivazione.

- **Quaderno di campagna**: riquadro "Meteo degli appezzamenti in coltivazione" sopra i filtri, una riga per appezzamento dei piani di produzione in corso (azienda e commerciale dei filtri; con un piano scelto, il suo appezzamento): adesso, prossimi giorni, finestra per trattare. Al massimo 30 appezzamenti.
- **Scheda del piano di produzione**: riquadro Meteo del suo appezzamento nella colonna destra.

## 1.10.1 (2026-12-03)

Avvisi delle previsioni per la dashboard di doliFarm. Nessuna riattivazione.

- `dolitraceWeatherPlannedAlerts()`: trattamenti e fertilizzazioni pianificati nei prossimi giorni con previsioni oltre le soglie di doliField sugli appezzamenti delle aree (o del piano di produzione), con la prima finestra adatta.

## 1.10.0 (2026-12-02)

Piano A+ (quaderno unico): un solo elenco, una sola "Nuova registrazione", menu più corto, schede con lo stesso comportamento, registro come stampa dell'elenco. Dati e regole del registro invariati. Da installare con doliFarm 1.14.0. **Riattivare doliTrace** (menu).

- **Quaderno di campagna in un solo elenco** (piano A+, passo 1): nuova voce "Tutte le registrazioni" nel Quaderno di campagna con operazioni colturali, trattamenti fitosanitari, fertilizzazioni e raccolte insieme. Colonne tipo, riferimento, data, azienda (con più aziende), piano di produzione, appezzamento (le registrazioni su più appezzamenti con "+n"), descrizione, prodotti con quantità, stato. Filtri per azienda e tecnico, tipo (gruppi Operazioni colturali con ogni tipo, Registro trattamenti e fertilizzazioni, Raccolte), stato (le versioni sostituite del registro solo su richiesta), piano di produzione, riferimento o descrizione e periodo, ricordati al ritorno; ordinamento per data, riferimento e azienda. I dati restano nelle loro tabelle con le loro regole.
- **Un solo "Nuova registrazione"** (piano A+, passo 2): nuova voce di menu e pagina in cui si sceglie cosa registrare e si apre la scheda giusta: Trattamento fitosanitario e Fertilizzazione (registro, con le sue regole spiegate), Raccolta, e le operazioni colturali divise in Lavorazioni del terreno, Semina e impianto, Cure colturali, Irrigazione, Fasi della coltura (altri tipi aggiunti al dizionario in "Altre operazioni"), con ricerca del tipo. Il tipo scelto è già compilato nella scheda; aperta da un piano di produzione, anche il piano. Nell'elenco "Tutte le registrazioni" e nel tab Operazioni del piano un solo pulsante "Nuova registrazione" al posto di quelli per ogni tipo. I tipi "Trattamento fitosanitario" e "Concimazione" del dizionario portano al registro, "Raccolta principale" alla scheda della raccolta.
- **Menu del Quaderno di campagna più corto** (piano A+, passo 3): le sezioni Operazioni, Raccolte e Registro trattamenti (con le loro voci Elenco, Nuovo, Esporta, Importa) sono sostituite da voci sotto "Tutte le registrazioni": Operazioni colturali, Registro trattamenti e fertilizzazioni, Raccolte (l'elenco unico con il filtro del tipo), "Importa da file" (trattamenti, operazioni e raccolte; si apre sul primo tipo che l'utente può importare) ed "Esporta il registro". Le voci Nuovo di ogni tipo sono sostituite da "Nuova registrazione". Gli elenchi di prima, con tutte le colonne, le azioni di massa e l'esportazione di Dolibarr, restano raggiungibili dai link in cima a "Tutte le registrazioni" e dai riquadri e dalle pagine che li usavano.
- **Schede con lo stesso comportamento** (piano A+, passo 4): operazioni e raccolte convalidate dicono "Convalidato" (prima "Attivo") e quelle annullate "Annullato" (prima "Disabilitato"), con gli stessi colori del registro, anche nei filtri degli elenchi. Pulsanti nello stesso ordine sulle tre schede: Modifica e Convalida sulla bozza; Ritorna a bozza (operazioni e raccolte) o Correggi e Annulla registrazione (registro) dopo la convalida; poi le azioni proprie (magazzino, costi, etichette, email, clona) ed Elimina in fondo. Sotto lo stato una riga spiega cosa permette: il registro dopo la convalida non si modifica e si corregge con una nuova versione; operazioni e raccolte si riportano in bozza per cambiarle. **Un'operazione convalidata non si modifica più direttamente** (prima il pulsante Modifica c'era sempre, anche con la semente già scaricata): si riporta in bozza, come le raccolte.
- **Registro dei trattamenti e delle fertilizzazioni come stampa dell'elenco** (piano A+, passo 5): con il filtro del registro (anche dal menu "Registro trattamenti e fertilizzazioni") l'elenco unico mostra "Stampa ed esporta il registro" con PDF, CSV e JSON per l'azienda e il periodo dei filtri (senza periodo l'anno in corso) e la scelta delle registrazioni sostituite e annullate. Il contenuto è quello dell'esportazione di prima, richiesto dalla legge: il registro è sempre completo, i filtri di tipo, stato, piano e ricerca non si applicano. "Esporta il registro" resta per le scelte con più aziende.
- **Riattivare doliTrace** (voci di menu).

## 1.9.0 (2026-12-02)

Audit 02, fase 1: bozze con "Bozza n.", meteo nella lingua dell'installazione. Da installare con doliFarm 1.14.0. Nessuna riattivazione.

- **Bozze con "Bozza n. 16" invece di "(PROV16)"** (audit 02, CAMPO-01): nell'intestazione delle schede di operazioni, raccolte e piani di produzione, nei link degli elenchi, nelle registrazioni da controllare, nella home del Quaderno e nelle schede PDF. Il riferimento resta lo stesso (anche nella navigazione e nei file); il numero definitivo arriva alla convalida.
- **Meteo osservato nella lingua dell'installazione**: il testo copiato da doliField in operazioni e trattamenti alla convalida è scritto nella lingua predefinita dell'installazione (o della società o del suo paese, se automatica), non in quella di chi convalida. I testi già salvati restano come sono.
- "Torna indietro" delle etichette delle raccolte: prima la chiave non tradotta "Back".

## 1.8.1 (2026-12-02)

- Correzione: l'attivazione della 1.8.0 si fermava con "Table 'llx_bom_extrafields' doesn't exist": il campo "Codice del processo" va sulle distinte base con il tipo `bom_bom` (tabella `llx_bom_bom_extrafields`). Riattivare doliTrace.

## 1.8.0 (2026-12-02)

Fasi 0, 2, 3, 4, 5, 6, 7 e 8 del piano dell'audit 02 (CAMPO / Quaderno di campagna). Da installare con doliFarm 1.13.0. Dopo l'aggiornamento **riattivare doliTrace** (pulizia dei modelli di documento, nuove colonne di operazioni e raccolte, nuova tabella delle destinazioni, campo "Codice del processo" delle distinte base, voci di menu "Da controllare" e condizione del menu Biologico).

- **Biologico solo quando serve** (CAMPO-18, con doliFarm develop): se nessuna azienda gestita è biologica il menu Biologico (registri bio, ispezioni, nuova ispezione) non compare, nella scheda e nel PDF dell'operazione non compaiono stato biologico della semente e riferimenti della banca dati sementi, nella scheda e nel PDF della raccolta lo stato bio del prodotto (prima "Non biologico"), nella tracciabilità lo stato bio dell'appezzamento e le colonne dello stato bio di lotto e operazioni. I valori biologici già registrati restano visibili. In configurazione di doliFarm "Mostra sempre le funzioni del biologico" le rimette tutte. **Riattivare doliTrace** (condizione dei menu).
- **Import di operazioni colturali e raccolte** (CAMPO-14): la pagina di import ha tre schede, "Trattamenti e fertilizzazioni" (il registro, come prima), "Operazioni colturali" e "Raccolte", ognuna con il suo modello CSV (una riga per registrazione). Il piano di produzione si indica con il riferimento, oppure con appezzamento (riferimento, particella IACS o riferimento catastale) e coltura EPPO, cercato tra i piani in corso alla data. Operatore e macchina non trovati non bloccano la riga. Le registrazioni sono create in bozza; il magazzino delle raccolte si muove alla convalida. Trattamenti e fertilizzazioni restano nell'import del registro.
- **Anteprima dell'import con quattro esiti** (CAMPO-14, anche per il registro): ogni riga del file è *Corretta*, *Da verificare* (si importa, con gli avvisi da completare nella scheda), *Duplicata* (già presente o ripetuta nel file) o *Respinta* (con la causa), con una colonna che riassume la registrazione, i contatori per esito che filtrano la tabella e il riepilogo prima della conferma.
- **Export del registro in due blocchi** (CAMPO-15): "Registro pronto (PDF)", il registro impaginato da stampare o consegnare, ed "Esporta dati (CSV/JSON)" per gli altri programmi, con un pulsante per formato. In multiazienda, con più aziende gestite, si possono scegliere più aziende: PDF e CSV le mettono in un solo file (una sezione per azienda nel PDF, le colonne dell'azienda nel CSV); il JSON resta per una azienda o per tutte.
- **Ricerca di tracciabilità per prodotto, appezzamento e periodo** (CAMPO-16): sotto la ricerca per codice o lotto, filtri per prodotto raccolto, appezzamento (solo quelli con raccolte visibili all'utente) e date di raccolta, con l'elenco delle raccolte trovate.
- **Storia visuale del lotto** (CAMPO-16): in cima alla storia della raccolta una sequenza di riquadri Origine → Campo (operazioni, trattamenti) → Raccolta → Trasformazione → Magazzino → Vendite e destinazioni, ognuno con il dato principale e il link alla sezione; i passi senza dati sono attenuati. Per il lotto di un prodotto finito: Raccolte di origine → Trasformazione → Lotto finito → Magazzino → Vendite.
- **Giacenza e vendite del lotto finito** (CAMPO-16): cercando il lotto di un prodotto finito, oltre alle raccolte di origine, la giacenza attuale per magazzino, i clienti e i movimenti di quel lotto.
- **Lotto proposto negli ordini di produzione a scelta** (decisione D5): nuova opzione nella configurazione di doliTrace, "lotto della raccolta + riferimento del prodotto" (281126A1-OLIO, come prima, predefinito) oppure "lotto della raccolta + codice del processo + numero" (281126A1-E01, E02...). Il codice del processo è un nuovo campo della distinta base ("Codice del processo"), altrimenti la prima lettera della distinta; il numero segue i lotti già fatti con la stessa base e lo stesso codice. Il suffisso -BIO/-INCONV resta.
- **Destinazione del lotto della raccolta** (CAMPO-09): nella raccolta convalidata il riquadro "Destinazione del lotto" mostra quanto è in magazzino e quanto è senza destinazione, e permette di dare al lotto, anche in parti: *Vendita* (ordine cliente in bozza con prodotto e quantità; il lotto si sceglie nella spedizione), *Trasformazione* (ordine di produzione in bozza da una distinta base convalidata che consuma il prodotto raccolto; senza distinta base si chiede di crearne una), *Conferimento a terzi* (scarico del lotto con destinatario e documento di trasporto), *Autoconsumo* e *Scarto* (scarico del lotto, per lo scarto con motivo obbligatorio). Gli scarichi usano le classi di magazzino di Dolibarr. Ordini e ordini di produzione impegnano la quantità finché non è spedita o consumata, così il lotto non si promette due volte. Una destinazione si può togliere (lo scarico viene annullato; il documento creato resta). Le destinazioni compaiono nella pagina di tracciabilità. Una raccolta con destinazioni non si riporta in bozza né si elimina. Nuova tabella `llx_dolitrace_harvest_dest`, creata alla riattivazione.
- **Avvisi prima della raccolta** (CAMPO-08): nella scheda della raccolta e nella conferma della convalida, gli intervalli di sicurezza dei trattamenti convalidati ancora in corso alla data della raccolta (prodotto, trattamento, giorni, data da cui si può raccogliere) e i trattamenti in bozza del piano fino a quella data.
- **Modulo dell'operazione a sezioni** (CAMPO-02): 1. Cosa e dove (tipo, piano, titolo), 2. Quando e chi (date, tempo, operatore, macchina), 3. Dettagli dell'operazione (i campi del tipo), poi "Meteo osservato" e "Superficie e costi" richiudibili, chiusi se vuoti. In una nuova operazione le sezioni dopo la prima compaiono quando si sceglie il tipo. Per una sarchiatura i campi visibili passano da 21 a 11, più le due sezioni chiuse. Anche la modifica usa le sezioni.
- **Valori proposti nella nuova operazione** (CAMPO-03): data e ora attuali; operatore: l'ultimo dell'operazione più recente del piano, altrimenti l'utente collegato; macchina: l'ultima usata dall'azienda per quel tipo; superficie dell'appezzamento del piano mostrata sotto il piano e come suggerimento del campo Superficie (vuoto: si usa quella). Un valore scelto dall'utente non viene sostituito quando cambiano piano o tipo.
- **Registrazioni da controllare** (CAMPO-11, nuova voce "Da controllare" nel menu del Quaderno di campagna): bozze di operazioni, raccolte e trattamenti di tutte le aziende che l'utente può vedere, con la situazione, il primo motivo (gli altri passandoci sopra), azienda, piano, data, descrizione e tecnico; più vecchie in alto. Filtri per azienda, tecnico, tipo, situazione (da controllare, da completare, da verificare, da convalidare, in programma, tutte le bozze, convalidati con avvisi) e periodo, ricordati quando si torna alla pagina. Contatori per situazione. Convalida di una registrazione o di più registrazioni selezionate per chi ha il permesso, solo se da convalidare o in programma e con registro non chiuso da un'ispezione; quelle da completare o con avvisi si aprono nella scheda. Prova di carico: 1.300 bozze in 0,8 s.
- **Home del Quaderno, riquadro "Da fare"** (CAMPO-12): contatori (da completare, da verificare, da convalidare, in programma nei prossimi 7 giorni, convalidati con avvisi) che aprono la pagina filtrata, prime registrazioni da controllare con "Convalida" o "Apri".
- Elenchi dei trattamenti: la situazione delle bozze è più veloce (gli oggetti non vengono ricreati per ogni riga).

- **Situazione delle registrazioni calcolata dai dati** (CAMPO-06): operazioni, raccolte e registrazioni dei trattamenti in bozza sono *Da completare* (mancano dati per la convalida, con l'elenco), *Da verificare* (avvisi: impieghi, dosi, intervallo di sicurezza, patentino, biologico...), *In programma* (data futura) o *Da convalidare* (dati completi, nessun avviso); quelle convalidate mostrano *Convalidato il … da …* e, per i trattamenti, *Convalidato con avvisi* con il numero di avvisi. Nessun nuovo stato nel database. La situazione compare sotto l'intestazione della scheda e nella colonna Stato degli elenchi (il motivo passando sopra).
- **Data e utente della convalida di operazioni e raccolte**: prima non venivano salvati (solo i trattamenti li avevano). Nuova colonna `fk_user_valid`; per le registrazioni convalidate prima di questa versione data e utente restano vuoti. **Riattivare doliTrace** dopo l'aggiornamento.

- **Solo le schede agricole come modelli PDF** (CAMPO-07): tolti i modelli generati da ModuleBuilder per operazioni, raccolte e piani di produzione (impaginazione da documento commerciale e modelli ODT). Alla riattivazione vengono disattivati, le registrazioni che li avevano scelti tornano alla scheda e le impostazioni `OPERATION_ADDON_PDF`, `HARVEST_ADDON_PDF`, `CROPPLAN_ADDON_PDF` che li indicavano vengono tolte.
- **Nuova scheda PDF del piano di produzione**: piano, fascicolo, date, appezzamento, coltura e azienda, produzione attesa, numero di operazioni, trattamenti e raccolte (con quante sono convalidate), costi, nota e QR della scheda. Prima il piano aveva solo il modello di ModuleBuilder.
- Schede PDF: accanto allo stato "Convalidato" anche la data della convalida, quando c'è; per il piano gli stati del piano (In corso, Chiuso...).
- **Etichetta dei tipi di operazione disattivati** (CAMPO-04): le operazioni salvate con un tipo poi disattivato nel dizionario mostrano l'etichetta, non il codice, in scheda, elenco (anche nel filtro), home del Quaderno, operazioni e costi del piano, tracciabilità, app di campo e provenienza dei costi. Nelle scelte di una nuova operazione restano solo i tipi attivi; modificando un'operazione il suo tipo resta selezionabile.
- **Operazioni demo con codici vecchi**: le 4 operazioni del piano demo del grano importate prima della 1.2.0 (`OP_SOIL_PLOW`, `OP_SOIL_HARROW_ROT`, `OP_SOWING_PRECISION`, `OP_MONITOR_PEST`, codici assenti dal dizionario) passano ai codici del dizionario usati dallo script demo da allora (Aratura, Affinamento, Semina / Trapianto, Monitoraggio / Scouting) alla riattivazione.

## 1.7.0 (2026-12-01)

Avvisi dei trattamenti per la panoramica di doliFarm, trasformazione nel PDF, resa con unità diverse, tracciabilità su più livelli (sezione 6 del piano dell'audit 01). Dopo l'aggiornamento **riattivare doliTrace** (nuova colonna dei trattamenti e calcolo degli avvisi di quelli già convalidati). Da installare con doliFarm 1.12.0.

- **Numero di avvisi del trattamento salvato alla convalida** (nuova colonna `warnings_count`, fuori dall'impronta di integrità): la panoramica PROFESSIONAL di doliFarm conta le aziende con trattamenti convalidati con avvisi senza ricalcolarli uno per uno. All'attivazione del modulo si calcola per i trattamenti già convalidati. **Riattivare doliTrace** dopo l'aggiornamento.
- **Sezione Trasformazione nella scheda PDF di tracciabilità** della raccolta, come nella pagina: ordini di produzione che hanno consumato il lotto (data, quantità consumata) e prodotti e lotti ottenuti. Compare solo se il lotto è stato trasformato (modulo MRP).
- **Tracciabilità su più livelli di trasformazione** (per esempio un olio ottenuto da una miscela di oli): cercando il lotto di un prodotto finito si risale attraverso gli ordini di produzione fino ai lotti di raccolta, anche quando un lotto consumato è stato prodotto da un altro ordine; la pagina interna mostra il numero di livelli e i lotti intermedi (con il collegamento alla loro ricerca), la pagina pubblica i lotti intermedi. Nella tracciabilità di una raccolta la sezione Trasformazione (pagina e PDF) segue il lotto a valle: ordini che lo hanno consumato, poi ordini che hanno consumato i lotti ottenuti, con le colonne Livello e Lotto consumato quando i livelli sono più di uno. Al massimo 10 livelli; un lotto già visto non si segue di nuovo, così i giri chiusi non bloccano la ricerca.
- **Resa con materie prime in unità diverse**: le materie prime di raccolta consumate si sommano nell'unità della prima prevista nell'ordine di produzione (quella della resa attesa), convertendo pesi tra loro (kg, q, t) e volumi tra loro (L, hl); prima le quantità si sommavano così come erano. Ogni riga usa la sua unità, altrimenti quella del prodotto. Le righe in unità non convertibili (per esempio litri con kg, o cassette) sono escluse dalla resa e indicate con un avviso.
- Scheda PDF: intestazione "Soggetto terzo" della tabella a valle tradotta (prima "ThirdParty").

## 1.6.0 (2026-12-01)

Trasformazione con gli ordini di produzione di Dolibarr e testi dell'audit 01. Dopo l'aggiornamento **riattivare doliTrace** (hook degli ordini di produzione, campo prodotto Resa attesa); per la trasformazione attivare prima i moduli Distinte base e MRP. Da installare con doliFarm 1.9.0.

Audit 01 della dashboard, fase 5: trasformazione con gli ordini di produzione di Dolibarr (moduli Distinte base e MRP).

- **Resa** nella scheda dell'ordine di produzione e nella pagina della produzione: prodotto finito sulla materia prima di raccolta consumata (es. "15,20 l ogni 100 kg"). Nuovo campo del prodotto **Resa attesa** (unità di prodotto finito ogni 100 unità di materia prima): con la resa attesa compare lo scostamento, con avviso oltre il 20%.
- **Lotto del prodotto finito proposto** nella pagina della produzione: lotto della raccolta consumata + riferimento del prodotto, con il suffisso `-BIO` o `-INCONV` quando tutti i lotti di raccolta usati hanno lo stesso stato. Si aggiorna mentre si scelgono i lotti da consumare e si può sempre cambiare. Vale anche per i sottoprodotti (righe da produrre aggiunte all'ordine).
- **Tracciabilità attraverso la trasformazione**: la pagina di tracciabilità di una raccolta mostra gli ordini di produzione che hanno consumato il lotto e i lotti ottenuti (link alla loro tracciabilità); cercando il lotto di un prodotto finito compaiono gli ordini di produzione e le raccolte di origine. Anche la pagina pubblica: il codice del lotto di un prodotto finito (es. olio) elenca le raccolte da cui è ottenuto. Un solo livello di trasformazione; la scheda PDF non include ancora la trasformazione.
- **Da fare dopo l'aggiornamento**: disattivare e riattivare doliTrace (nuovi hook `mocard`/`moproduction` e campo Resa attesa).

- **Data di creazione di operazioni e raccolte**: ora viene salvata (colonna `datec`, prima sempre vuota) alla creazione e nella copia; si vede nella scheda Informazioni e serve al portafoglio della dashboard per le bozze vecchie. Le registrazioni già esistenti restano senza.

Audit 01 della dashboard, fase 1: lingua e formati (DASH-06).

- **Stato del piano di produzione convalidato**: "In corso" (prima "Attivo"), come nella situazione dell'azienda.
- **Riferimenti in italiano**: le nuove operazioni sono numerate `OP` + anno e mese (es. `OP2612-0001`), le nuove raccolte `RAC` (prima `OPERATION` e `HARVEST`); i riferimenti esistenti non cambiano.
- **Testi**: maiuscole all'italiana ("Nuova raccolta", "Registra operazione"), corretto "Lista delle Raccote" in "Elenco delle raccolte", "processo pianificato" come nel menu di Dolibarr.

## 1.5.17 (2026-11-30)

Raccolte, documenti e tracciabilità, dai test del 28/11/2026 (fase 5). Dopo l'aggiornamento **riattivare doliTrace** (nuovi modelli di documento).

- **Prodotto raccolto nel piano**: il campo "Prodotto raccolto" è visibile nella scheda del piano, con il "+" per creare il prodotto. Se resta vuoto, al salvataggio si prende quello dell'ultimo piano dell'azienda con la stessa coltura (poi di qualunque azienda).
- **Raccolta dal piano**: scegliendo il piano nella nuova raccolta la pagina si ricarica con il prodotto del piano (bloccato) e la sua unità; se il piano non ha il prodotto, si propone quello della coltura. Tolto il richiamo a un campo inesistente del piano.
- **Raccolto finora**: nella scheda del piano la somma delle raccolte non annullate, convertita nell'unità della produzione prevista, con la percentuale della stima; in rosso oltre la soglia. Salvando una raccolta, avviso (non blocco) se il totale supera la stima di oltre il 20% (costante `DOLITRACE_HARVEST_OVER_ESTIMATE_PCT`).
- **Schede PDF**: nuovi modelli "scheda" di operazione e raccolta, predefiniti, con i dati raggruppati (operazione, piano e appezzamento, meteo, stato della coltura, prodotto, irrigazione, costi; per la raccolta prodotto, quantità, lotto e tracciabilità) e il QR: la scheda per l'operazione, la tracciabilità del lotto per la raccolta.
- **Pagina pubblica**: sezione con il QR del lotto, l'indirizzo della pagina e il codice breve.

## 1.5.16 (2026-11-30)

Operazioni e registro trattamenti e fertilizzazioni, dai test del 28/11/2026 (fase 4, decisioni del 30/11/2026 in `docs/armonizzazione_operazioni_registro.md` di doliFarm). Dopo l'aggiornamento **riattivare doliTrace** (categoria dei contoterzisti).

- **Un solo ingresso**: nella nuova operazione i tipi "Trattamento fitosanitario" e "Concimazione" (segnati "→ Registro trattamenti") aprono la nuova registrazione del registro con il piano e la macchina; non si creano più operazioni di questi tipi (quelle già salvate restano).
- **Fertirrigazione**: salvando un'irrigazione con fertirrigazione senza registrazione collegata si crea da sola una fertilizzazione in bozza nel registro (piano e superficie, date, macchina; prodotto, dose e quantità se il prodotto è un fertilizzante di doliFarm), collegata all'irrigazione, da completare e convalidare.
- **Tab Operazioni del piano = cronologia**: operazioni e registrazioni del registro insieme, per data, con i pulsanti per nuova operazione, nuovo trattamento e nuova fertilizzazione.
- **Operatore** (registro): sotto la scelta, patentino e scadenza, in rosso se mancanti o scaduti alla data del trattamento; se l'azienda non ha operatori, l'indicazione per crearne uno. Nuovo avviso alla convalida per il patentino non indicato.
- **Contoterzista**: categoria fornitore "Contoterzista" creata alla riattivazione; la lista mostra i terzi della categoria e il "+" crea un fornitore già nella categoria. Tolti dalla scheda "Registrazione del contoterzista", "Firmata", "Data firma" (restano in tabella): il modulo del contoterzista si allega; avviso se manca.
- **Allegati dalla scheda**: sezione "Allegati" per caricare la relazione tecnica della giustificazione bio e il modulo del contoterzista senza passare dal tab Documenti. Il riquadro "Oggetti collegati" compare solo se ci sono collegamenti.
- **Convalida**: testo della conferma più semplice; gli avvisi su un prodotto hanno il link "Apri la scheda del prodotto"; l'avviso sul biologico dice cosa fare.
- "Motivo" diventa **Motivo dell'intervento**, con un aiuto ed esempi per trattamenti e fertilizzazioni.
- **Schede allineate**: operazione e registrazione del registro hanno lo stesso ordine (tipo, piano, inizio e fine, descrizione o motivo, operatore, macchina, meteo, dati specifici, prodotti) e gli stessi nomi ("Data e ora inizio", "Data e ora fine", "Macchina", "Condizioni meteo"); anche la registrazione mostra in testa piano, "Torna al piano" e appezzamento.
- Operazioni con data futura: tolto il blocco della convalida introdotto in 1.5.15 (resta solo il periodo del piano).

## 1.5.15 (2026-11-30)

Scheda dell'operazione, dai test del 28/11/2026 (fase 3). Dopo l'aggiornamento **riattivare doliTrace** (pulizia degli stati vuoti).

- In testa alla scheda il **piano di produzione** con "Torna al piano" (tab Operazioni del piano) e l'**appezzamento**; anche nella creazione dal piano l'appezzamento è mostrato.
- **Campi secondo il tipo** di operazione (categoria del dizionario dei tipi): irrigazione e fertirrigazione solo per le irrigazioni, semente bio (stato, BDSB) solo per semina, trapianto e impianto, profondità solo per le lavorazioni del suolo, prodotto e quantità solo per semina, concimazione, difesa, irrigazione e pascolo. Un campo già compilato resta visibile; nella vista i campi vuoti di altri tipi non compaiono. "Materiale riproduttivo (bio)" diventa "Semente: stato biologico".
- **Tempo impiegato** calcolato da inizio e fine (nel modulo e al salvataggio, se vuoto), sempre modificabile.
- **Lotto del prodotto**: proposte dei lotti in giacenza nel magazzino dei mezzi tecnici dell'azienda del piano (modulo Lotti), con giacenza e scadenza; resta scrivibile.
- **Date future**: un'operazione nel futuro si può registrare (pianificazione) ma resta in bozza; la convalida è rifiutata finché la data non è passata. Il controllo del periodo del piano (inizio e fine) c'era già.
- **Ricalcola costi**: il messaggio dice da quale stima dei costi di doliFarm vengono manodopera, macchine e servizi (€/ha × superficie), o avvisa se per il tipo non c'è una stima, se la stima è tutta a zero o se manca la superficie.
- **Oggetti collegati**: il riquadro compare solo se ci sono collegamenti; il menu generico "Collega a" di Dolibarr (ordini, fatture...) è tolto.
- Lista delle operazioni del piano: il tipo con l'etichetta del dizionario invece del codice.
- Correzione: un'operazione creata senza stato (app, import) restava con stato vuoto invece di bozza; quelle esistenti diventano bozze alla riattivazione.
- `ajax/harvest_lots.php`: intestazione con caratteri di controllo corretta.

## 1.5.14 (2026-11-30)

Scheda del piano di produzione, dai test del 28/11/2026 (fase 2). Dopo l'aggiornamento **riattivare doliTrace** (nuova colonna `yield_unit`).

- **Fascicolo** preso dall'azienda: non si sceglie più ed è mostrato in sola lettura; se l'azienda non ha un fascicolo, errore "configurazione mancante" con il link per importarlo (agli altri utenti: chiedere all'amministratore). Il "+" accanto al fascicolo è tolto. Anche al salvataggio il fascicolo è impostato dall'azienda.
- **Appezzamenti** solo dell'azienda del piano, anche quelli in bozza (un appezzamento appena creato con il "+"); prima erano filtrati anche per fascicolo e quelli senza fascicolo sparivano. Senza azienda: "Scegliere prima l'azienda".
- Cambiando l'azienda la pagina si ricarica senza perdere i dati scritti.
- **Stima di produzione** con la sua unità (come le raccolte: kg, q, t...) e la **resa prevista per ettaro** calcolata con la superficie dell'appezzamento.
- Tab **Operazioni** e **Raccolte** con il numero di registrazioni.
- Tolto il campo "Rif. Tracciabilità" (doppione del passaporto digitale accanto al QR).
- "Rif. Prog." diventa **Progetto**, con un aiuto, ed è mostrato solo con il modulo Progetti attivo. "Rif. Appez." diventa "Appezzamento".

## 1.5.13 (2026-11-30)

Correzioni dai test del 28/11/2026 (fase 1). Da usare con doliFarm 1.7.1, che porta il "+" che non perde i dati.

- Setup, nuova sezione **Convalida automatica**: piano di produzione, operazione e raccolta create dalla scheda possono essere convalidate subito, senza bozza. Il registro trattamenti e l'app di campo creano sempre bozze. Se la convalida non riesce la registrazione resta in bozza con il motivo.
- Stato di piani, operazioni e raccolte non più modificabile nella scheda e tradotto nelle liste.
- Riferimenti con l'etichetta: piano di produzione nelle schede di operazione, raccolta e trattamento (righe delle superfici); prodotto con il nome nelle schede e nelle liste di operazioni e raccolte del piano; liste a tendina di piani, operazioni e raccolte con codice ed etichetta.
- Scheda del piano: "+" accanto alla coltura per crearne una nuova e tornare al piano.
- Scheda operazione, unità di misura: "Quantità di prodotto" e "Dose per ettaro" con l'unità del prodotto, "Tempo impiegato (min)", "Profondità di lavorazione (cm)". La dose per ettaro (prima "Q.tà/Ha", senza uso) è calcolata da quantità e superficie; se si scrive solo la dose, la quantità è dose × superficie.
- Operatore del registro trattamenti: "+" per crearne uno nuovo.

## 1.5.12 (2026-11-30)

Correzioni dai test del 28/11/2026 (fase 0). Riattivare doliTrace solo per ripulire le fasi BBCH "0" già salvate.

- Scheda operazione: **Quantità**, **Q.tà/Ha** e **Profondità suolo** non avevano la casella di inserimento (tipo di campo `decimal`, che Dolibarr non gestisce): ora sono campi numerici normali.
- Fase BBCH: lasciando la lista vuota si salvava "0", che poi compariva nella lista come fase senza significato. Ora la scelta vuota vuol dire "nessuna fase"; alla riattivazione le fasi "0" già salvate vengono svuotate.

## 1.5.11 (2026-11-24)

Menu della suite. Dopo l'aggiornamento **riattivare doliTrace** (menu); da usare con doliFarm 1.6.1.

- Niente più top menu "QdC": le voci sono la sezione **Quaderno di campagna** del menu a sinistra di doliFarm (piani di produzione, operazioni, raccolte, registro trattamenti, biologico, tracciabilità). "Aiutami" e "App di campo" sono dichiarati solo da doliFarm.
- I link dei riquadri della Home (trattamenti e raccolte in bozza) aprono il menu doliFarm.

## 1.5.10 (2026-11-18)

- Piano di produzione nuovo: il controllo di unicità del codice di tracciabilità (UUID) interrogava la tabella senza prefisso ed era sempre saltato (errore "Table ... dolitrace_cropplan doesn't exist" nel log).

## 1.5.9 (2026-11-18)

Regole di coerenza, meteo rilevato in campo, correzioni dei costi e app di campo 1.7.0. Dopo l'aggiornamento **riattivare doliTrace** (colonne di `llx_dolitrace_pwa_receipt`, colonne del meteo rilevato di operazioni e trattamenti, dizionario delle fasi fenologiche); richiede doliFarm 1.5.14.

- Operazioni, trattamenti e raccolte devono avere la data nel periodo del piano di produzione (web, app, import); il piano non accetta una fine prima dell'inizio né date che lascerebbero fuori le sue registrazioni.
- Piano di produzione: fascicoli e appezzamenti della sola azienda scelta, appezzamenti del fascicolo scelto; controllo al salvataggio.
- Trattamento: fascicolo, piano, operatore e macchina dell'azienda scelta. Operazione: la macchina è un elenco delle macchine dell'azienda del piano (prima era un numero).
- Meteo rilevato in campo con operazioni e trattamenti: ora della rilevazione, temperatura, vento, umidità (web, app, import/export dei trattamenti, impronta dei trattamenti solo se compilato); valori in intervallo, rilevazione entro 12 ore dall'intervento; avviso per vento e temperatura oltre le soglie di doliField nei trattamenti fitosanitari. Il meteo del modello (doliField) resta nel suo campo.
- Costi di produzione: cambiando superficie, tipo, data, piano, prodotto o quantità di un'operazione i costi calcolati in automatico (e la durata) si ricalcolano; un costo scritto a mano resta. Il totale del piano si aggiorna anche dopo la cancellazione e lo spostamento su un altro piano di operazioni, raccolte e trattamenti, e dopo le modifiche dei prodotti di un trattamento (prima restava il valore vecchio fino all'apertura della scheda Costi).
- Dizionario "Fasi fenologiche (BBCH)", scala generale, creato e completato dal modulo all'attivazione; fase dell'operazione da elenco.
- App 1.7.0 (API 2): lingua del telefono; "doliFarm" al posto di "Dolibarr"; la "i" diventa X e chiude l'info; meteo che non esce dal riquadro; durata calcolata da inizio e fine; date limitate al piano; tab Appezzamenti / Piani di produzione; ultime 5 registrazioni per tipo con "Vedi tutte" (anche i trattamenti); icone per aggiornamento non riuscito e registrazioni non inviate; modifica e cancellazione delle proprie bozze inviate dall'app finché restano bozze; banner di installazione; "Come funziona senza rete" nell'info; Indietro che torna al livello superiore e conferma prima di lasciare un modulo non salvato; con azienda singola niente nome dell'azienda nelle righe; macchine e operatori solo dell'azienda del piano, avviso per operatore senza patentino.

## 1.5.8 (2026-11-18)

Menu. Dopo l'aggiornamento **riattivare doliTrace** (menu).

- Correzione: la voce "App di campo" non compariva sotto "Aiutami" (Dolibarr cerca la voce madre solo tra quelle con posizione più bassa).

## 1.5.7 (2026-11-18)

App di campo 1.6.1 e menu. Dopo l'aggiornamento **riattivare doliTrace** (menu); richiede doliFarm 1.5.11.

- "App di campo" sotto "Aiutami", nella stessa sezione in fondo al menu a sinistra.
- App di campo 1.6.1: quando torna in primo piano con la rete (al massimo ogni 10 minuti) cerca una nuova versione, senza doverla chiudere e riaprire; il messaggio "Nuova versione dell'app pronta" compare una volta sola.
- Installazione su Android: con "Installa" Android 15 e 16 possono bloccare l'app ("App non sicura bloccata... versione precedente di Android"), anche da Chrome; è un problema noto di Chrome. Le istruzioni indicano menu ⋮ → "Aggiungi a schermata Home" → "Crea scorciatoia".

## 1.5.6 (2026-11-18)

App di campo 1.6.0. Dopo l'aggiornamento non serve riattivare il modulo: l'app si aggiorna aprendola con la rete.

- Scheda dell'appezzamento: scorrendo a sinistra o a destra (o con i tasti ‹ › in alto) si passa all'appezzamento successivo o precedente, nell'ordine dell'elenco e con la ricerca attiva; "Indietro" torna all'elenco.
- Piani di produzione dell'appezzamento uno alla volta ("Piano 1 di 3"): scorrendo sul piano o con i tasti ‹ › si passa agli altri piani dello stesso appezzamento.
- Pagina **Info** (icona in alto a destra): utente, azienda, server e ultimo aggiornamento, uscita da Dolibarr e cancellazione dei dati del telefono; indicazioni sulla privacy; spazio per le personalizzazioni (nessuna per ora); informazioni e contatti di doliFarm, versione e licenza.
- La risposta di sessione dell'API dell'app riporta anche il nome dell'azienda e l'indirizzo di logout.

## 1.5.5 (2026-11-18)

Menu e app di campo 1.4.1. Dopo l'aggiornamento **riattivare doliTrace** (menu); richiede doliFarm 1.5.10.

- "App di campo" e "Aiutami" in fondo al menu a sinistra, dopo un separatore; QdC secondo nel top menu.
- App di campo 1.4.1: la scansione legge anche il QR della scheda e del PDF dell'appezzamento (`?id=`), compila il campo Riferimento e apre la scheda; se l'appezzamento non è nei dati del telefono mostra il link alla scheda in Dolibarr. Lo stesso QR viene letto una volta sola.
- Installazione su Android: usare Chrome. Da Samsung Internet Android segnala l'app come "creata per una versione precedente di Android"; l'app lo ricorda quando è aperta da Samsung Internet.

## 1.5.4 (2026-11-18)

Trattamenti, foto e meteo dall'app di campo, che ora si chiama doliFarm (la 1.5.3 non è stata pubblicata ed è inclusa qui). Dopo l'aggiornamento **riattivare doliTrace**: registra il nuovo permesso e lo script `sql/update_dolitrace_draft_ref.sql` sistema le bozze e l'indice dei documenti esistenti. Poi assegnare "Usare l'app di campo: bozze di trattamenti" a chi registra i trattamenti dal telefono.

- App di campo 1.4.0: **meteo di doliField sul telefono**, scaricato con gli altri dati e consultabile senza rete.
  - Scheda dell'appezzamento: previsione dei prossimi 3 giorni (minima e massima, pioggia, vento) e finestre adatte ai trattamenti nelle 48 ore, secondo le soglie di doliField; fonte e ora della previsione, con un avviso se i dati hanno più di un giorno.
  - Moduli di operazione e trattamento: meteo previsto all'ora indicata (temperatura, vento, pioggia durante e nelle ore dopo). Per i trattamenti fitosanitari, gli avvisi di vento, pioggia e temperatura oltre le soglie, già sul telefono.
  - Il registro continua a riportare il meteo copiato alla convalida per l'ora della registrazione, con il dato migliore disponibile in quel momento (stazione, rianalisi ERA5-Land, previsione).
- App di campo 1.3.1: si chiama **doliFarm** (nome sotto l'icona e nel titolo) e si apre con una pagina con il logo di doliFarm, il nome dell'app e la versione. Un tocco la chiude prima. Su Android il nome cambia quando Chrome aggiorna l'app installata; su iPhone serve reinstallarla (Condividi > Aggiungi alla schermata Home).


- App di campo 1.3.0: trattamenti fitosanitari e fertilizzazioni dal campo, come bozze sull'appezzamento del piano di produzione. Si indicano superficie, BBCH, operatore (proposto quello collegato all'utente), macchina, volume d'acqua e uno o più prodotti della stessa botte, ognuno con dose e unità, quantità totale (calcolata se lasciata vuota) e lotto.
  - Prodotti: per i fitosanitari quelli autorizzati sulla coltura del piano, con "Mostra anche i prodotti non autorizzati". Avversità proposte dagli impieghi dell'etichetta, oppure scelte dal dizionario.
  - Lotti: quelli del magazzino mezzi tecnici dell'azienda, con la giacenza al momento dello scaricamento. Il lotto resta modificabile in ufficio e la convalida controlla la giacenza vera.
  - Avvisi sul telefono, anche senza rete: impiego non autorizzato su coltura o avversità, dose fuori etichetta o oltre la massima, prodotto revocato, sospeso o scaduto, non ammesso in biologico su un appezzamento bio, patentino o controllo della macchina scaduti, giacenza del lotto insufficiente. Non bloccano il salvataggio. Dopo l'invio l'app mostra gli avvisi completi del registro (gruppi FRAC, carenza, azoto, meteo).
- Nuovo permesso "Usare l'app di campo: bozze di trattamenti", separato da quello di operazioni e raccolte: il trattamento entra nel registro. Chi ha la scrittura del registro può usare l'app anche senza.
- Pagina "App di campo": elenco delle funzioni aggiornato; agli amministratori, i permessi da assegnare.
- App: l'avviso "Nuova versione pronta" compare anche quando l'aggiornamento è stato scaricato mentre l'app era aperta in un'altra pagina.
- App di campo 1.2.0 (foto): fino a 5 foto per operazione, raccolta o trattamento, dalla fotocamera o dalla galleria. Le foto vengono ridotte sul telefono (lato lungo 1600 px, JPEG sotto 1 MB) e restano nel telefono finché non vengono inviate. Si inviano dopo la loro registrazione e arrivano nella scheda Documenti della bozza. Inviata due volte, una foto non si duplica. Con foto in attesa non si possono cancellare i dati del telefono.
- Server: nuova chiamata `photo` dell'endpoint dell'app. Accetta solo JPEG fino a 4 MB, solo su registrazioni inviate dall'app dallo stesso utente, al massimo 5 per registrazione.
- Bozze di operazioni e raccolte: ricevono il riferimento provvisorio `(PROVid)` alla creazione, come gli altri oggetti di Dolibarr. Prima restavano senza riferimento e i loro documenti finivano in una cartella comune. Anche la copia di una registrazione nasce come bozza `(PROVid)` e non più come "Copy_Of_...".
- Convalida di piani di produzione, operazioni, raccolte e trattamenti: l'indice dei documenti (`ecm_files`) restava sul percorso `(PROVid)` e i file non comparivano più nella scheda Documenti. Il modello di ModuleBuilder cercava il percorso senza la cartella del modulo. Ora l'indice segue la cartella rinominata.

## 1.5.2 (2026-11-18)

Help per ruolo (richiede doliFarm 1.5.9 per la separazione; con una versione precedente compaiono i testi per gli utenti). Dopo l'aggiornamento non serve riattivare il modulo.

- Testi separati per ruolo: unità della raccolta (dizionario "Unità" solo agli amministratori), nessun magazzino mezzi tecnici, pagina pubblica non attiva, app di campo senza https (agli utenti "avvisare l'amministratore").

## 1.5.1 (2026-11-18)

Correzioni di sicurezza e dell'app di campo. Dopo l'aggiornamento non serve riattivare il modulo.

- Sicurezza: liste e schede di piani di produzione, operazioni e raccolte (scheda, note, documenti, contatti, agenda) non controllavano i permessi di doliTrace: il controllo generato da ModuleBuilder era legato alla costante `DOLITRACE_ENABLE_PERMISSION_CHECK`, mai impostata, e senza di essa ogni utente collegato poteva leggere, modificare, convalidare e cancellare. Ora i permessi di lettura, scrittura e cancellazione valgono sempre (restano i filtri per azienda). Verificare che gli utenti che usano queste pagine abbiano i permessi di doliTrace.
- App di campo 1.1.1: quantità della raccolta e superficie dell'operazione in un campo di testo con la virgola o il punto come separatore decimale; in alcuni browser il campo numerico scartava la virgola e 12,5 diventava 125 senza avviso. Un valore non valido dà l'errore del campo.
- App di campo: le unità con simboli (mm³, µl) comparivano con il codice HTML (`mm&sup3;`).

## 1.5.0 (2026-11-18)

App di campo (PWA) per il telefono: consultazione senza rete, QR dei cartelli, registrazione di operazioni e raccolte come bozze. Dopo l'aggiornamento **riattivare doliTrace** (nuova tabella, nuovo permesso, nuova voce di menu) e assegnare il permesso "Usare l'app di campo" a chi registra dal telefono. L'app richiede https.

- App di campo (PWA), fase 2 del piano: endpoint JSON `ajax/pwa.php` con la sessione di Dolibarr. `session` (utente, permessi, token), `data` (appezzamenti, piani di produzione aperti, ultime operazioni e raccolte, tempi di carenza in corso, tipi di operazione, unità, macchine; solo le aziende visibili all'utente), `send` (POST con token: bozze di operazioni e raccolte, fino a 50 per invio). Ogni registrazione ha un identificativo generato dal telefono: se arriva due volte si restituisce quella già creata (tabella `llx_dolitrace_pwa_receipt`). Le bozze riportano nella nota privata chi le ha registrate e quando.
- App di campo (PWA), fase P1, riscritta da zero in `pwa/` al posto del prototipo: JavaScript senza framework e senza librerie da CDN, icone locali, service worker (l'app parte senza rete), dati in IndexedDB per giorni senza rete. Elenco degli appezzamenti con ricerca; scheda dell'appezzamento con piani aperti, carenze in corso, ultime operazioni e raccolte; lettura del QR dei cartelli con la fotocamera (lettore del browser su Android, libreria jsQR 1.4.0 in copia locale su iPhone, licenza Apache 2.0 in `pwa/assets/vendor/jsqr/`) o scrivendo il riferimento; appezzamento più vicino con il GPS; avvisi per dati vecchi e login scaduto (`pwa/login.php` riporta all'app dopo il login); con un altro utente sullo stesso telefono i dati del precedente vengono cancellati. Italiano, inglese, francese.
- App di campo, fase P2: dalla scheda dell'appezzamento "+ Operazione" e "+ Raccolta" su ogni piano aperto (solo con il permesso). La registrazione si salva nel telefono e parte subito se c'è rete, altrimenti quando torna (anche dopo giorni: tentativo ogni minuto e al ritorno nell'app); in Dolibarr arriva come bozza. Avviso sempre visibile con quante registrazioni aspettano e da quanti giorni; pagina "Da inviare" con "Invia ora", le registrazioni rifiutate con il motivo (si correggono o si eliminano) e le ultime inviate con il link alla bozza. Le registrazioni di un altro utente rimaste sul telefono non vengono cancellate: l'app chiede di accedere con quell'utente; "Cancella i dati" è bloccato finché ci sono registrazioni da inviare. Controlli sul telefono uguali a quelli del server.
- Nuova pagina "App di campo" nel menu di doliTrace: cosa fa, come installarla su Android e iPhone, QR dell'indirizzo dell'app.
- Nuovo permesso "Usare l'app di campo" (`dolitracepwa`/`use`): crea solo bozze di operazioni e raccolte sulle aziende visibili, senza modifica né cancellazione. Chi ha già la scrittura di operazioni o raccolte può usare l'app anche senza.
- Sicurezza: tolti `ajax/dolitraceoperation.php`, `ajax/dolitraceharvest.php` e `ajax/dolitracecropplan.php`, generati da ModuleBuilder e mai usati: con il permesso di scrittura permettevano di cambiare qualsiasi campo di operazioni, raccolte e piani (anche convalidati e di altre aziende) senza token CSRF.

## 1.4.2 (2026-11-18)

Correzioni della protezione CSRF. Dopo l'aggiornamento non serve riattivare il modulo.

- Etichette QR delle raccolte: "Crea il PDF" mostrava l'errore della protezione CSRF di Dolibarr ("Token not provided") invece del PDF; il modulo ora invia il token.
- Costi del piano di produzione: la matita per modificare una riga del preventivo era bloccata dalla stessa protezione.

## 1.4.1 (2026-11-17)

Correzioni trovate nei test di accettazione sul Docker. Dopo l'aggiornamento **riattivare doliTrace** (normalizzazione delle unità delle raccolte).

- Ricerca "in tutti i campi" negli elenchi di piani di produzione, raccolte, operazioni e registro: dava un errore SQL (operazioni: pagina vuota). Ora cerca in riferimento e titolo, nelle raccolte anche in lotto e UUID di tracciabilità, nel registro nel riferimento; con un solo risultato apre la scheda.
- Unità delle raccolte scritte a mano: all'attivazione diventano quelle della lista anche quando cambiano solo maiuscole e minuscole ("Kg" → "kg", "LT" → "L", "t" → "T"); prima il confronto del database, che non distingue le maiuscole, le lasciava com'erano.
- Inglese: titolo della home "Field notebooks" (era "Home Dolitrace").

## 1.4.0 (2026-11-17)

Tracciabilità, fase T2: pagina pubblica dal QR in etichetta. Dopo il `git pull` va riattivato il modulo (campi aggiuntivi "Storia").

- Pagina pubblica `public/trace.php?u=<UUID>`, senza login, leggera e per telefono, in italiano, inglese o francese secondo il browser. Mostra le sole raccolte convalidate: prodotto e foto, azienda (nome commerciale, logo, comune, sito, certificato bio), data di raccolta, lotto, codice breve, coltura, appezzamento e comune, stato bio, riepilogo dei trattamenti (numero, ammessi in bio, giorni dall'ultimo trattamento alla raccolta), note pubbliche della raccolta. Se il lotto viene da più raccolte della stessa azienda, le mostra tutte. Mai clienti, prezzi, quantità, operatori, note private, dati catastali o del fascicolo. Risposta identica (404) per UUID inesistente, raccolta non convalidata o pagina non attiva; nessun cookie.
- Setup di doliTrace, sezione "Pagina pubblica di tracciabilità": attivazione (spenta per default), indirizzo pubblico di Dolibarr per i QR, elenco dei trattamenti con data e sostanza attiva (spento: solo riepilogo), mappa OpenStreetMap dell'appezzamento (spenta: solo nome e comune).
- Campi aggiuntivi "Storia (pagina pubblica)" su soggetti terzi e prodotti, pubblicati nella pagina.
- Scheda della raccolta: il QR apre la pagina pubblica quando è attiva (altrimenti la pagina interna), con il collegamento "Pagina pubblica"; nuovo pulsante "Etichette QR" sulle raccolte convalidate.
- Modulo di tracciabilità per il sito aziendale: nel setup il codice HTML da copiare (con anteprima e scelta dell'azienda se ce ne sono più di una). Il visitatore scrive il codice breve o il lotto in etichetta e si apre la pagina pubblica; se più prodotti corrispondono, la pagina li elenca. La pagina pubblica accetta ora anche codice breve e lotto (`?c=`) e ha un campo di ricerca.
- Etichette QR in PDF su fogli A4 adesivi (3 x 8 da 70 x 37 mm, 2 x 5 da 105 x 57 mm, 2 x 4 da 105 x 74 mm): prodotto, lotto, data di raccolta, azienda, codice breve; si possono saltare le etichette già usate del primo foglio.

## 1.3.3 (2026-11-17)

Condizioni meteo da doliField 0.3.0 (solo con doliField attivo). Basta il `git pull`, senza riattivare il modulo: nessuna colonna nuova.

- Registrazioni dei trattamenti su superfici: la scheda in bozza mostra le condizioni meteo dell'appezzamento del piano di produzione nel periodo del trattamento (temperatura, umidità, vento, pioggia durante e nelle ore dopo, fonte) con il pulsante "Usa nella registrazione"; alla convalida, se il campo Condizioni meteo è vuoto, vi si copia il testo, che entra nell'hash della registrazione.
- Avvisi meteo sui trattamenti fitosanitari in bozza: vento, pioggia durante e dopo il trattamento e temperatura oltre le soglie della configurazione di doliField.
- Operazioni: alla convalida, se il campo Condizioni meteo è vuoto, vi si copiano le condizioni dell'appezzamento nel periodo dell'operazione (testo breve, 128 caratteri).

## 1.3.2 (2026-11-06)

Scarico del seme dalle semine. Dopo l'aggiornamento disattivare e riattivare il modulo (colonne nuove sulle operazioni).

- Semine e impianti convalidati scaricano il seme (prodotto, lotto e quantità dell'operazione, nell'unità del prodotto) dal magazzino dei mezzi tecnici dell'azienda, alla data dell'operazione. Il ritorno in bozza, l'annullamento e la cancellazione lo stornano alla stessa data; una modifica di prodotto, lotto, quantità o piano storna e scarica di nuovo. Un errore di magazzino non blocca l'operazione: il seme resta "da regolarizzare" con il motivo e il pulsante Regolarizza magazzino.
- Registri bio: i movimenti delle semine hanno l'origine "Semina o impianto"; la scheda Sementi mostra l'acquisto del lotto (ordine o ricevimento, fornitore e certificato bio) e lo stato del magazzino.
- Più piani di produzione in bozza di seguito (prima il secondo dava "riferimento già esistente").

## 1.3.1

Correzione della gestione di una o più aziende. Richiede doliFarm 1.5.1. Dopo l'aggiornamento non serve riattivare il modulo (nessuna modifica al database).

- Filtri azienda di export, import, registri bio e ispezioni: solo le aziende gestite, fissa in modalità azienda singola.

## 1.3.0

Tracciabilità delle raccolte, trattamenti dal piano di produzione, ispezioni bio, lotti e costi del piano. Richiede doliFarm 1.5.0 o successiva: aggiornare doliFarm prima di doliTrace, poi disattivare e riattivare doliTrace (tabelle delle ispezioni e del preventivo, colonne nuove su trattamenti, operazioni e piani, menu). Requisito minimo PHP 8.2 e Dolibarr 23; provato su PHP 8.4, MySQL 8.4 e Dolibarr 24.0.2.

### Tracciabilità
- UUID proprio per ogni raccolta (le raccolte esistenti lo ricevono all'attivazione), QR corretto, pagina "Tracciabilità" con la storia a monte e a valle e scheda PDF.
- Riferimenti numerati correttamente (prima tutti -0001).

### Piano di produzione
- Azienda scelta solo tra le aziende gestite, fissa in modalità azienda singola.
- Tab "Registro trattamenti" con creazione e import dal piano; un piano per registrazione; tab "Storia" con PDF e CSV.
- Tab "Costi": preventivo (operazioni previste con costi standard per ettaro) e consuntivo (operazioni, trattamenti con prodotti al prezzo medio ponderato, raccolte), scostamento, costo per ettaro e per unità raccolta; totali del piano aggiornati automaticamente.
- Operazioni: superficie e costi calcolati da costi standard e prezzo medio dei prodotti se vuoti, pulsante "Ricalcola costi".

### Registro dei trattamenti
- Fitosanitari cercati anche nel catalogo del Ministero; prodotti ammessi in biologico in evidenza sulle superfici bio.

### Raccolte e lotti
- Lotto nuovo (codice proposto dal piano) o aggiunta a un lotto aperto dello stesso prodotto; controllo dello stato bio del lotto alla convalida.
- Unità da elenco (dizionario delle unità di Dolibarr, con q, hl, cassetta, bin) e conversione nell'unità del magazzino.

### Biologico
- Ispezioni bio (anche dei trasformatori): organismo dal dizionario di doliFarm, ispettore, campioni, esito, verbale; la chiusura congela operazioni, raccolte e periodi bio fino alla data dell'ispezione e salva una copia in sola lettura dei registri (JSON con SHA-256 e PDF); riapertura con permesso dedicato e motivo.
- Menu QdC: sezione "Biologico" e voce "Tracciabilità".

### Altro
- Home del modulo con dati reali (piani in corso, ultime raccolte e operazioni) e controllo dei permessi.
- Traduzioni italiane, inglesi e francesi complete.
- Dati demo: la raccolta si inserisce una sola volta.

## 1.2.0

Produzione biologica nel quaderno di campagna, dati AGEA e registri bio. Richiede doliFarm 1.4.0 o successiva: aggiornare doliFarm prima di doliTrace, poi disattivare e riattivare doliTrace (colonne, dizionari e menu nuovi). Requisito minimo PHP 8.2 e Dolibarr 23; provato su PHP 8.4, MySQL 8.4 e Dolibarr 24.0.2.

### Registro dei trattamenti
- Stato bio dell'appezzamento copiato sulle superfici alla convalida; avvisi su appezzamenti bio o in conversione per agrofarmaci e fertilizzanti non ammessi o da verificare (conferma esplicita e proposta di nuova conversione), rame oltre 28 kg/ha in 7 anni (setup).
- Giustificazione dei fitosanitari (dizionario dei tipi e riferimento).
- Avvisi sugli usi autorizzati (coltura, avversità, dose, intervallo di sicurezza, numero di trattamenti per coltura), sulle resistenze (FRAC/IRAC) e sui prodotti revocati o sospesi.
- Avversità cercate su tutto il database EPPO, aggiunte al dizionario se mancano.
- Dati AGEA: metodo di applicazione, controllo dell'irroratrice, sementi in migliaia di semi, quantità AGEA, operatori e macchine, azoto dei fertilizzanti liquidi in zona vulnerabile; quantità di magazzino nell'unità del prodotto.
- Export JSON in formato 1.4: eventi colturali e irrigazioni, siti di stoccaggio con le giacenze, operatori, macchine, sezione `organic`.

### Operazioni colturali e raccolte
- Eventi colturali e irrigazioni del quaderno, data di fine e fase BBCH; semina con stato bio del materiale e deroga BDSB.
- Raccolte: stato bio del prodotto alla convalida, suffisso -BIO o -INCONV nel lotto, sottomagazzino dedicato allo stato, avvisi per magazzino di un altro stato e lotti misti; carico nel magazzino dei prodotti del fascicolo.

### Registri bio (nuova pagina QdC → Raccolte → Registri bio, sola lettura)
- Registro di carico e scarico per prodotto e lotto con giacenza iniziale e progressiva, origine, controparte e suo certificato bio.
- Bilancio di massa per coltura e stato con confronto con l'anno precedente; riepilogo per appezzamento al posto del PAP.
- Sementi e deroghe, mezzi tecnici usati con l'esito bio, trattamenti, acquisti, raccolte, vendite.
- Fascicolo bio annuale in PDF con tutte le sezioni; PDF e CSV di ogni registro. Formato provvisorio, da adattare alle richieste dell'organismo di controllo.

### Altro
- Visibilità per commerciale negli elenchi a discesa e filtro "Commerciale" nelle liste; gruppo "Quaderno di campagna" nella Vista globale della home.
- Licenza AGPL-3.0 o successiva, titolare Luigi Grillo - doliFarm.com.
- Correzioni dai test di accettazione: import (duplicati), PDF del registro, fusi orari, scheda informazioni delle operazioni.

## 1.1.0

Registro dei trattamenti e delle fertilizzazioni (Reg. UE 2023/564) e magazzino delle raccolte con le classi di Dolibarr. Richiede doliFarm 1.3.0 o successiva (operatori, fertilizzanti, visibilità per commerciale e azienda unica): aggiornare doliFarm prima di doliTrace. Dopo l'aggiornamento disattivare e riattivare il modulo per creare tabelle, dizionari e menu.

### Registro dei trattamenti e delle fertilizzazioni
- Nuovo oggetto Registrazione (riferimento REG): trattamento fitosanitario o fertilizzazione, su superfici, spazi chiusi o sementi; azienda e fascicolo, date di inizio e fine, motivo, operatore, contoterzista, macchina, volume d'acqua, condizioni meteo.
- Superfici trattate solo dai piani colturali validati in corso alla data (appezzamento, coltura con codice EPPO, particella, zona vulnerabile ai nitrati, fase BBCH), oppure fabbricati o lotti di semente.
- Prodotti: agrofarmaci con avversità (dizionario con codici EPPO) o fertilizzanti con titolo di N, P2O5 e K2O; dose con unità (dizionario "Unità di dose"), quantità totale calcolata da dose e superficie o indicata a mano, azoto distribuito per ettaro, lotto.
- Convalida: controlli dei dati obbligatori, copia nella registrazione dei dati delle anagrafiche, impronta SHA-256 del contenuto e verifica di integrità, storico delle azioni. Le registrazioni convalidate non si modificano: si correggono con una nuova versione (riferimento -V2, -V3...) o si annullano con un motivo. Le registrazioni fatte oltre 30 giorni dal trattamento sono segnate come tardive.
- Magazzino: alla convalida i prodotti escono dal magazzino dei mezzi tecnici dell'azienda con MouvementStock; se lo scarico non riesce la riga resta "da regolarizzare" senza bloccare la registrazione; storno su correzione e annullamento.
- Avvisi, che non bloccano la convalida: patentino o controllo funzionale scaduti, registrazione tardiva, autorizzazione del prodotto scaduta, dose oltre il massimo, raccolte entro l'intervallo di sicurezza, azoto di origine zootecnica oltre il limite annuo in zona vulnerabile (setup, 170 kg N/ha per default).
- Esportazione per azienda e periodo: PDF del registro, CSV (una riga per prodotto e superficie) e JSON con verifica di integrità.
- Importazione da CSV con le colonne dell'esportazione: verifica del file, poi creazione delle registrazioni in bozza; le registrazioni già presenti sono scartate.
- Lista e schede rispettano la visibilità delle aziende per commerciale di doliFarm.
- Nuovi permessi: lettura, creazione e modifica, eliminazione delle bozze, convalida.

### Raccolte e piani colturali
- Raccolte: carico nel magazzino di produzione alla validazione e alla riapertura, scarico al ritorno in bozza, all'annullamento e all'eliminazione, con MouvementStock e origine collegata; niente più SQL diretto sulle giacenze. Un errore di magazzino blocca il cambio di stato.
- Validazione del piano colturale: prodotto e codice lotto calcolati dal riferimento definitivo.
- Magazzino di produzione salvato per id (DOLITRACE_WAREHOUSE_PROD): l'attivazione non tenta più di ricrearlo.

### Altro
- Script SQL idempotenti; i dati demo passano in sql/demo/ e si importano a mano.
- Pagina di setup: tolti i parametri di esempio di ModuleBuilder.
- Requisito minimo Dolibarr 23, come doliFarm.

## 1.0

Initial version
