# HelvetiTDFN

[English](README.md) · [Français](README-fr_FR.md) · [Deutsch](README-de_DE.md) · **Italiano**

Modulo gratuito per [Dolibarr](https://www.dolibarr.org), destinato alle imprese svizzere che applicano il **metodo delle aliquote saldo**.
Registra vendite e costi **IVA inclusa**, senza righe IVA separate. (TDFN è l'abbreviazione francese di aliquota saldo.)

> ### ⚠️ Da leggere prima dell'installazione
> - **Versione di prova.** Il modulo è stato testato solo con documenti fittizi, non ancora con una contabilità reale.
> - **Provatelo prima su una copia dei vostri dati**, mai direttamente sul vostro Dolibarr di produzione.
> - **L'utilizzo è a vostro rischio.** L'autore non offre alcuna garanzia e declina ogni responsabilità: vedi [Responsabilità](#responsabilità).

## Fa per voi?

**Sì**, se la vostra impresa applica le aliquote saldo e volete una contabilità IVA inclusa in Dolibarr.

**No**, se applicate il **metodo effettivo**: i vostri conti IVA sarebbero errati. Non attivate questo modulo.

## Che cosa cambia il modulo

Dolibarr separa sempre l'IVA. Con le aliquote saldo non deducete l'imposta precedente e l'imposta dovuta è una percentuale della cifra d'affari: queste righe separate sono inutili.

### Con «Contabilità (partita doppia)»

Vendita di 1'000.00 IVA esclusa all'8,1 % (esempio fittizio):

| Conto | Solo Dolibarr | Con HelvetiTDFN |
| --- | ---: | ---: |
| Clienti (dare) | 1'081.00 | 1'081.00 |
| Vendite (avere) | 1'000.00 | **1'081.00** |
| IVA dovuta (avere) | 81.00 | nessuna riga |

Acquisto di 500.00 IVA esclusa all'8,1 % (esempio fittizio):

| Conto | Solo Dolibarr | Con HelvetiTDFN |
| --- | ---: | ---: |
| Acquisti (dare) | 500.00 | **540.50** |
| Imposta precedente (dare) | 40.50 | nessuna riga |
| Fornitori (avere) | 540.50 | 540.50 |

Lo stesso vale per note di credito, note spese, acconti e sconti.

### Con «Contabilità (semplificata)»

In questa modalità non esistono registrazioni contabili: il modulo agisce sul rapporto *Entrate/Uscite*. L'analisi dei **documenti registrati** conta vendite e costi IVA inclusa, poi deduce i pagamenti IVA registrati. L'analisi dei **pagamenti** è già IVA inclusa in Dolibarr e non cambia.

### Che cosa non cambia mai

Le vostre fatture, i relativi PDF e le registrazioni già trasferite in contabilità. Nessun file di Dolibarr viene modificato.

## Che cosa non fa il modulo

- **Non calcola l'imposta dovuta** e non prepara il rendiconto IVA.
- Non contabilizza l'imposta dovuta: registratela voi stessi per ogni periodo.
- Non gestisce l'imposta sull'acquisto (prestazioni dall'estero).

## Installazione

1. **Eseguite una copia di sicurezza** della banca dati e dei documenti.
2. Scaricate `module_helvetitdfn-x.y.z.zip` e installatelo dall'elenco dei moduli di Dolibarr, nella scheda per i moduli esterni. In alternativa, copiate la cartella `helvetitdfn` in `htdocs/custom/`.
3. Attivate **HelvetiTDFN**.
4. Aprite le impostazioni e indicate la **data di inizio**, di preferenza il primo giorno di un esercizio. Fatelo **prima del prossimo trasferimento in contabilità**.
5. Salvate.

> Senza data di inizio, **tutti** i documenti non ancora trasferiti sono registrati IVA inclusa, anche quelli vecchi.

Aggiornamenti: la ricerca di aggiornamenti nell'elenco dei moduli di Dolibarr annuncia le nuove versioni (dalla 1.2.1). Legge solo il numero di versione su GitHub e non invia alcun vostro dato. Per aggiornare, installate il nuovo file ZIP allo stesso modo.

## Controllare il primo trasferimento

1. Aprite l'anteprima del giornale delle vendite e di quello degli acquisti, senza trasferire.
2. Verificate che non ci siano più righe IVA e che la vendita o il costo riporti l'importo IVA inclusa.
3. Verificate che il totale dare sia uguale al totale avere.
4. Trasferite un breve periodo, poi confrontate i saldi di clienti e fornitori con le fatture aperte.

Se una cifra non torna, non trasferite e disattivate il modulo.

## Impostazioni

| Impostazione | Effetto |
| --- | --- |
| Data di inizio | I documenti con data anteriore restano trattati come in Dolibarr da solo. |
| Vendite, Acquisti, Note spese | Ogni tipo di documento può essere disattivato. |
| Sconti | Solo partita doppia. |

- Uno sconto o una perdita su un cliente insolvente segue la data della sua fattura. Una nota di credito segue la propria data. Un acconto utilizzato più tardi segue la data dell'acconto.
- Se un periodo comprende la data di inizio, i giornali degli acquisti e delle note spese considerano solo i documenti anteriori e mostrano un messaggio. Trasferiteli, poi scegliete un periodo che inizia alla data di inizio.
- Facoltativo: la costante `HELVETITDFN_FAMILY` colloca il modulo in una sezione a vostra scelta.

## Tornare indietro

Disattivate il modulo: i trasferimenti successivi tornano a essere quelli di Dolibarr da solo. Le registrazioni già trasferite restano IVA inclusa. Per rifarle, eliminatele dal libro contabile e trasferite di nuovo, oppure ripristinate la copia di sicurezza.

## Limiti noti

- Dolibarr contabilizza gli sconti solo a partire dalla versione 23.
- Perdite su clienti insolventi: Dolibarr non le contabilizza fino alla versione 24. Registratele voi stessi, IVA inclusa. Se una versione successiva di Dolibarr le contabilizza, il modulo include l'IVA nella perdita quando *Vendite* è attivo.
- Contabilità semplificata: gli sconti non sono dedotti nei rapporti. *Storico vendite*, *Storico acquisti* e il risultato per progetto mostrano ancora l'IVA separata.
- La vista «già trasferito» di un giornale è ricalcolata con le impostazioni attuali. Il libro contabile non cambia.
- Non testati: fatture di avanzamento lavori, ritenuta di garanzia, valute estere.

## Compatibilità

Dolibarr 21 o successivo, PHP 7.4 o successivo. Testato con Dolibarr 21.0.4, 22.0.5, 23.0.4, 24.0.5 e 25.0.0-beta, con PHP 8.3 e MariaDB.

## Il vostro parere

Segnalate problemi o idee nelle [issue di GitHub](https://github.com/jazzmasterdonkey/helvetitdfn/issues). Indicate le versioni di Dolibarr e PHP, il tipo di contabilità, la registrazione ottenuta e quella attesa.
**Non pubblicate mai dati reali**: sostituite nomi e importi.

## Responsabilità

Questo modulo è un software libero, fornito gratuitamente e **così com'è, senza alcuna garanzia**, esplicita o implicita, in particolare di esattezza, di conformità alle norme fiscali o contabili o di idoneità a uno scopo particolare.

**Nella misura massima consentita dalla legge, l'autore e i collaboratori declinano ogni responsabilità** per qualsiasi danno diretto o indiretto legato all'utilizzo del modulo o all'impossibilità di utilizzarlo. Ciò comprende in particolare registrazioni errate, rendiconti IVA inesatti, riprese d'imposta, interessi di mora, multe, perdite di dati e perdite finanziarie.

- Restate **gli unici responsabili** della vostra contabilità, dei vostri rendiconti IVA, delle copie di sicurezza e del controllo dei risultati.
- Il modulo e la sua documentazione **non costituiscono una consulenza** fiscale, contabile o giuridica. In caso di dubbio, rivolgetevi a uno specialista o all'AFC.
- L'autore non si impegna a fornire assistenza, correzioni o aggiornamenti.
- Il progetto è indipendente. Non è approvato né sostenuto dall'Amministrazione federale delle contribuzioni (AFC) o dall'associazione Dolibarr.

Si applicano gli articoli 15 e 16 della [licenza GPL v3](LICENSE). Se non accettate queste condizioni, non utilizzate il modulo.

## Licenza e autore

GPL-3.0-or-later, vedi [LICENSE](LICENSE). Autore: [jazzmasterdonkey](https://github.com/jazzmasterdonkey).
