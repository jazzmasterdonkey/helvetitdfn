# HelvetiTDFN

[English](README.md) · [Français](README-fr_FR.md) · **Deutsch** · [Italiano](README-it_IT.md)

Kostenloses Modul für [Dolibarr](https://www.dolibarr.org), für Schweizer Unternehmen, die mit **Saldosteuersätzen** abrechnen.
Es verbucht Erlöse und Aufwände **inklusive MWST**, ohne separate MWST-Zeilen. (TDFN ist die französische Abkürzung für Saldosteuersatz.)

> ### ⚠️ Vor der Installation lesen
> - **Testversion.** Das Modul wurde nur mit fiktiven Belegen getestet, noch nicht mit einer echten Buchhaltung.
> - **Testen Sie es zuerst mit einer Kopie Ihrer Daten**, nie direkt in Ihrem produktiven Dolibarr.
> - **Die Nutzung erfolgt auf eigenes Risiko.** Der Autor übernimmt keine Gewährleistung und lehnt jede Haftung ab: siehe [Haftung](#haftung).

## Ist es für Sie geeignet?

**Ja**, wenn Ihr Unternehmen mit Saldosteuersätzen abrechnet und Sie in Dolibarr inklusive MWST buchen möchten.

**Nein**, wenn Sie nach der **effektiven Methode** abrechnen: Ihre MWST-Konten wären falsch. Aktivieren Sie dieses Modul nicht.

## Was das Modul ändert

Dolibarr trennt die MWST immer ab. Mit Saldosteuersätzen machen Sie keine Vorsteuer geltend, und die geschuldete Steuer ist ein Prozentsatz des Umsatzes: Die separaten Zeilen sind unnötig.

### Mit «Buchhaltung (erweitert)», doppelte Buchhaltung

Verkauf von 1'000.00 exklusive MWST zu 8,1 % (fiktives Beispiel):

| Konto | Dolibarr allein | Mit HelvetiTDFN |
| --- | ---: | ---: |
| Debitoren (Soll) | 1'081.00 | 1'081.00 |
| Erlöse (Haben) | 1'000.00 | **1'081.00** |
| Geschuldete MWST (Haben) | 81.00 | keine Zeile |

Einkauf von 500.00 exklusive MWST zu 8,1 % (fiktives Beispiel):

| Konto | Dolibarr allein | Mit HelvetiTDFN |
| --- | ---: | ---: |
| Aufwand (Soll) | 500.00 | **540.50** |
| Vorsteuer (Soll) | 40.50 | keine Zeile |
| Kreditoren (Haben) | 540.50 | 540.50 |

Dasselbe gilt für Gutschriften, Spesenabrechnungen, Anzahlungen und Skonti.

### Mit «Buchhaltung (vereinfacht)»

In diesem Modus gibt es keine Buchungen: Das Modul wirkt auf den Bericht *Einnahmen/Ausgaben*. Die Analyse der **erfassten Belege** zählt Erlöse und Aufwände inklusive MWST und zieht dann die erfassten MWST-Zahlungen ab. Die Analyse der **Zahlungen** ist in Dolibarr bereits inklusive MWST und bleibt unverändert.

### Was sich nie ändert

Ihre Rechnungen, deren PDF und bereits in die Buchhaltung übertragene Buchungen. Keine Datei von Dolibarr wird verändert.

## Was das Modul nicht macht

- Es **berechnet die geschuldete Steuer nicht** und erstellt keine MWST-Abrechnung.
- Es verbucht die geschuldete Steuer nicht: Erfassen Sie diese für jede Periode selbst.
- Es behandelt die Bezugsteuer (Leistungen aus dem Ausland) nicht.

## Installation

1. **Sichern** Sie Ihre Datenbank und Ihre Dokumente.
2. Laden Sie `module_helvetitdfn-x.y.z.zip` herunter und stellen Sie es in der Modulübersicht von Dolibarr bereit, im Register für externe Module. Sie können auch den Ordner `helvetitdfn` nach `htdocs/custom/` kopieren.
3. Aktivieren Sie **HelvetiTDFN**.
4. Öffnen Sie die Einstellungen und legen Sie das **Startdatum** fest, am besten den ersten Tag eines Geschäftsjahres. Tun Sie dies **vor der nächsten Übertragung in die Buchhaltung**.
5. Speichern Sie.

> Ohne Startdatum werden **alle** noch nicht übertragenen Belege inklusive MWST verbucht, auch alte.

Aktualisierungen: Die Suche nach Aktualisierungen in der Modulübersicht von Dolibarr meldet neue Versionen (ab 1.2.1). Sie liest nur die Versionsnummer auf GitHub und sendet keine Ihrer Daten. Zum Aktualisieren stellen Sie die neue ZIP-Datei auf dieselbe Weise bereit.

## Die erste Übertragung prüfen

1. Öffnen Sie die Vorschau des Verkaufs- und des Einkaufsjournals, ohne zu übertragen.
2. Prüfen Sie, dass keine MWST-Zeile mehr vorhanden ist und Erlös oder Aufwand den Betrag inklusive MWST zeigt.
3. Prüfen Sie, dass das Total im Soll dem Total im Haben entspricht.
4. Übertragen Sie eine kurze Periode und vergleichen Sie die Salden der Debitoren und Kreditoren mit Ihren offenen Rechnungen.

Stimmt eine Zahl nicht, übertragen Sie nichts und deaktivieren Sie das Modul.

## Einstellungen

| Einstellung | Wirkung |
| --- | --- |
| Startdatum | Belege vor diesem Tag werden wie in Dolibarr allein behandelt. |
| Verkäufe, Einkäufe, Spesenabrechnungen | Jede Belegart kann deaktiviert werden. |
| Skonti | Nur doppelte Buchhaltung. |

- Ein Skonto oder ein Debitorenverlust folgt dem Datum seiner Rechnung. Eine Gutschrift folgt ihrem eigenen Datum. Eine später verrechnete Anzahlung folgt dem Datum der Anzahlung.
- Enthält ein Zeitraum das Startdatum, berücksichtigen das Einkaufs- und das Spesenjournal nur die früheren Belege und zeigen eine Meldung. Übertragen Sie diese und wählen Sie danach einen Zeitraum ab dem Startdatum.
- Optional: Die Konstante `HELVETITDFN_FAMILY` ordnet das Modul einer Rubrik Ihrer Wahl zu.

## Zurück zum Standard

Deaktivieren Sie das Modul: Die nächsten Übertragungen erfolgen wieder wie in Dolibarr allein. Bereits übertragene Buchungen bleiben inklusive MWST. Um sie neu zu erstellen, löschen Sie sie im Hauptbuch und übertragen Sie erneut, oder stellen Sie Ihre Sicherung wieder her.

## Bekannte Einschränkungen

- Dolibarr verbucht Skonti erst ab Version 23.
- Debitorenverluste: Dolibarr verbucht sie bis Version 24 nicht. Erfassen Sie sie selbst, inklusive MWST. Falls eine spätere Version von Dolibarr sie verbucht, rechnet das Modul die MWST in den Verlust ein, wenn *Verkäufe* aktiviert ist.
- Vereinfachte Buchhaltung: Skonti werden in den Berichten nicht abgezogen. *Verkaufsjournal*, *Einkaufsjournal* und das Ergebnis nach Projekt zeigen die MWST weiterhin separat.
- Die Ansicht «bereits übertragen» eines Journals wird mit den aktuellen Einstellungen neu berechnet. Das Hauptbuch ändert sich nicht.
- Nicht getestet: Teilrechnungen nach Baufortschritt, Garantierückbehalt, Fremdwährungen.

## Kompatibilität

Dolibarr ab Version 21, PHP ab Version 7.4. Getestet mit Dolibarr 21.0.4, 22.0.5, 23.0.4, 24.0.5 und 25.0.0-beta, mit PHP 8.3 und MariaDB.

## Rückmeldungen

Melden Sie Probleme oder Ideen in den [GitHub-Issues](https://github.com/jazzmasterdonkey/helvetitdfn/issues). Nennen Sie Ihre Versionen von Dolibarr und PHP, die Art der Buchhaltung, die erhaltene und die erwartete Buchung.
**Veröffentlichen Sie nie echte Daten**: Ersetzen Sie Namen und Beträge.

## Haftung

Dieses Modul ist freie Software. Es wird kostenlos und **ohne Mängelgewähr («wie besehen»)** bereitgestellt, ohne ausdrückliche oder stillschweigende Gewährleistung, insbesondere für Richtigkeit, Übereinstimmung mit steuerlichen oder buchhalterischen Vorschriften oder Eignung für einen bestimmten Zweck.

**Soweit gesetzlich zulässig, lehnen der Autor und die Mitwirkenden jede Haftung ab** für direkte oder indirekte Schäden aus der Nutzung des Moduls oder der Unmöglichkeit, es zu nutzen. Dazu gehören insbesondere falsche Buchungen, unrichtige MWST-Abrechnungen, Steuernachforderungen, Verzugszinsen, Bussen, Datenverluste und finanzielle Verluste.

- Sie bleiben **allein verantwortlich** für Ihre Buchhaltung, Ihre MWST-Abrechnungen, Ihre Datensicherungen und die Kontrolle der Ergebnisse.
- Dieses Modul und seine Dokumentation sind **keine** Steuer-, Buchhaltungs- oder Rechtsberatung. Wenden Sie sich im Zweifel an eine Fachperson oder an die ESTV.
- Der Autor verpflichtet sich weder zu Support noch zu Korrekturen oder Aktualisierungen.
- Dieses Projekt ist unabhängig. Es wird weder von der Eidgenössischen Steuerverwaltung (ESTV) noch vom Verein Dolibarr geprüft oder unterstützt.

Es gelten die Ziffern 15 und 16 der [Lizenz GPL v3](LICENSE). Wenn Sie diese Bedingungen nicht akzeptieren, verwenden Sie das Modul nicht.

## Lizenz und Autor

GPL-3.0-or-later, siehe [LICENSE](LICENSE). Autor: [jazzmasterdonkey](https://github.com/jazzmasterdonkey).
