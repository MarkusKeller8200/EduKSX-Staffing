# Konzept: EduKSX-Staffing – Einsatzplanung

Stand: 2026-12-24 · Modulschlüssel `staffing`, Repo EduKSX-Staffing · Status: **ENTWURF** · Verantwortlich: Markus Keller

**Verbindlichkeit** (nach [KONZEPT-VORLAGE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-VORLAGE.md)): **BESCHLOSSEN** = Vorgabe von Markus Keller mit Datum,
**EMPFOHLEN** = Vorschlag, **OFFEN** = vor der Umsetzung zu entscheiden, **ZU PRÜFEN** = Recht, Technik, Lizenz oder Kosten klären.
Der **Status** nennt den Stand der Arbeit: Offen, In Arbeit, Im Test, Erledigt. Ein Konzept ist keine Freigabe: Umgesetzt wird
erst, was als Issue mit `_1 bereit` freigegeben ist.

Die Fachregeln mit den Nummern `ST-…` (kantonale Werte, Formeln, Prüfregeln) stehen in
[ANFORDERUNGEN-STAFFING.md](ANFORDERUNGEN-STAFFING.md).

## 1. Ziel

EduKSX-Staffing plant den Einsatz von Lehrpersonen und weiteren Mitarbeitenden für ein Schuljahr: Stellen nach den Vorgaben des
Kantons Zürich, Klassen und Unterricht, Pensen und Berufsauftrag, Ressourcen und Budget, Freigabe und Anstellung, Pensenumfrage,
Stellvertretungen, Gespräche und Tagesstrukturen.

**Nichtziele:** keine Schüleradministration und Noten (→ `registry`), kein Stundenplan mit Zeiten und Räumen (→ `timetable`), keine
erfasste Arbeitszeit (→ `time`), keine Lohnberechnung, keine Dokumentablage.

## 2. Ablauf

```text
Budget ─► Gefässe (Lektionen, Aufgaben, Ämter) ─► Zuteilung an Personen ─► Pensum und Berufsauftrag
                                                                           └─► Freigabe ─► Anstellung
```

1. **Stellenplan:** Aus Schülerzahl, Sozialindex und kantonalen Werten entstehen die Vollzeiteinheiten (VZE).
2. **Gefässe:** Klassenlektionen, weitere Lektionen, Sonderpädagogik, Ämter und Aufgaben.
3. **Zuteilen:** Gefässe gehen an eine oder mehrere Personen. Pensum, Stunden und Prüfregeln sind sofort sichtbar.
4. **Freigeben:** Die Schulleitung gibt frei, der Stand wird eingefroren. Spätere Änderungen werden erkannt und verglichen.
5. **Anstellen:** Die Schulverwaltung stellt an und meldet zurück.
6. **Melden:** Das VZE-Tool des Volksschulamts wird im Original befüllt, nur in den Eingabezellen.

Zentrale Formel (ST-Z1): VZE Berufsauftrag = Schülerzahl × Sozialindex × Korrekturfaktor / (Basiswert × 100).

## 3. Entscheide

| Nr. | Frage | Entscheid | Verbindlichkeit | Status |
| --- | --- | --- | --- | --- |
| SF1 | Kantonale Grundlage | Vorgaben des Kantons Zürich zur Klassen- und Stellenplanung, als Parameter je Schuljahr | BESCHLOSSEN 16.11.2026 | Erledigt 🟢 |
| SF2 | VZE-Tool | exakt im Original befüllen, Formate und Formeln unverändert (ST-Z25) | BESCHLOSSEN | Erledigt 🟢 |
| SF3 | Gesetze und Begriffe in der Hilfe | LPG, LPVO und VVO durchsuchbar, Regeln verweisen auf den Paragrafen; Abkürzungen über EduKSX-Glossary (ST-L10, ST-L11) | BESCHLOSSEN | Erledigt 🟢 |
| SF4 | Planungsdaten | Umfang nach ST-P1 bis P3, P5, P8 bis P10 | BESCHLOSSEN | Erledigt 🟢 |
| SF5 | Ort | eigenes Repo EduKSX-Staffing, Schlüssel `staffing` (ersetzt den Entscheid vom gleichen Tag, Modul im Repo EduKSX-Planner) | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| SF6 | Stellvertretungen | gehören zu `staffing` | BESCHLOSSEN 26.11.2026 (Architektur #115) | Erledigt 🟢 |
| SF7 | Personaldossier und Gespräche | in diesem Modul, mit eigenen strengen Rechten | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| SF8 | Anstellungen in % und Wochenstunden | gemeinsam mit dem Unterricht | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| SF9 | Feinere Rechte | Rechte je Schule, ohne Teilrechte für Stufenleitungen | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |

## 4. Abgleich mit EduKSX-Architektur

| Stand im Prototyp | Gilt für dieses Konzept | Grundlage | Status |
| --- | --- | --- | --- |
| Eigenes Repo EduKSX-Staffing | gilt unverändert, Schlüssel `staffing` (SF5) | Entscheid 24.12.2026 | Erledigt 🟢 |
| Fristen im Jahreskalender von Flow | Fristen im Kalender von `planner` | Kachel 24.12.2026 | Erledigt 🟢 |
| Personen und Klassen aus Ident bzw. Core | aus `connect`, Zuteilungen der Lernenden aus `registry` | MODULE-UEBERSICHT | Erledigt 🟢 |
| Anmeldung nur über EduKSX-Ident, keine lokalen Konten | Lokales Login ist Standard in jedem Modul, Erwachsene mit Passkey (AN1, AN13); vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12); Ident ist ein weiterer Anbieter | [KONZEPT-ANMELDUNG](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md) | Erledigt 🟢 |
| Personen, Organisation und Schuljahre aus EduKSX-Core | `core` ist nur eine Bibliothek ohne Daten. Personen, Klassen und Schuljahr führt `connect`, Konten und Rollen `ident`. Bis `connect` produktiv ist, darf ein eigenständiges Modul Stammdaten befristet selbst führen, mit `platform_id` | [MODULE-UEBERSICHT](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md), #135 | Erledigt 🟢 |
| PostgreSQL 16, DB-Standard 1.3, API-Standard 1.2 | PHP 8.6 (Entscheid 28.12.2026, früher als KONZEPT-STACK mit 8.5), Laravel 13, Inertia/React/TypeScript, Node 26, PostgreSQL 18; DB-Standard 1.5 (1.6 im Test) und API-Standard 1.3 (1.4 im Test). SQL und OpenAPI des Prototyps sind vor der Übernahme daran anzugleichen | [KONZEPT-STACK](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-STACK.md) | Erledigt 🟢 |
| Eigene Oberflächen-Bausteine des Prototyps | Bausteine und Farben aus `@eduksx/ui` (DS32, DS34) | [KONZEPT-DESIGN](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DESIGN.md) | Erledigt 🟢 |

## 5. Anforderungen

### 5.1 Fachlich

| ID | Anforderung | Priorität | Herkunft (Prototyp / ANFORDERUNGEN-STAFFING.md) | Status |
| --- | --- | --- | --- | --- |
| STF-F-01 | Parameter je Kanton und Schuljahr pflegen (Faktor, Pauschalen, Basiswerte, Korrekturfaktor, Schulleitung, Pool, Höchstzahlen, Netto-Jahresarbeitszeit nach Alter) – mit Quelle und Gültigkeit. | MUSS | Parameter · ST-Z1–Z15, ST-B* | Im Test |
| STF-F-02 | Stellenplan berechnen: VZE Berufsauftrag, Schulleitung, Gestaltungspool, Koordination Sek, Therapie, DaZ – mit nachvollziehbarem Rechnungsweg und Rechtsgrundlage. | MUSS | Stellenplan und VZE · ST-Z1–Z8 | Im Test |
| STF-F-03 | Fächer und Lektionentafeln je Schuljahr (WL, Halbklassen, VZE je Klasse, kommunale Lektionen). | MUSS | Klassen · ST-Z12–Z13 | Im Test |
| STF-F-04 | Klassen mit Jahrgang, Abteilung, Lektionentafel, Schülerzahl, Vorjahresname; Prüfung der Höchstzahl mit Hinweis auf Massnahmen. | MUSS | Klassen · ST-Z14 | Im Test |
| STF-F-05 | Klassenlehrpersonen je Klasse mit frei aufteilbarem Stundenanteil (Standard 100 h, gleichmässig). | MUSS | Klassen | Im Test |
| STF-F-06 | Einsätze in vier Gruppen (Klassenlektionen, weitere Lektionen, Sonderpädagogik, Anstellungen) mit Einheit WL/%/WStd, Halbklassen, Semester, abweichendem Faktor, Ressource, Bemerkung. | MUSS | Unterricht und Einsätze | Im Test |
| STF-F-07 | Zuteilung eines Einsatzes an mehrere Personen; offene Lektionen sichtbar. | MUSS | Unterricht und Einsätze | Im Test |
| STF-F-08 | Matrix Klasse – Fach – Lehrperson mit Kennzeichnung der Klassenlehrpersonen und Differenz Soll/Ist je Klasse. | SOLL | Klasse – Fach – Lehrperson | Im Test |
| STF-F-09 | Personen der Planung (Art, kantonal/kommunal/weitere, vereinbarter BG, Vorjahrespensum, Berufseinführung, Fächer); Stammdaten aus `connect`. | MUSS | Personen und Pensen | In Arbeit (`connect` fehlt) |
| STF-F-10 | Pensum Soll/Ist je Person in % und Stunden mit Prüfregeln (Mindestpensum, Maximalpensum, Unterrichtsanteil, KLP-Mindestlektionen, Kustodie). | MUSS | Personen und Pensen · ST-P* | Im Test |
| STF-F-11 | Berufsauftrag: Gefässe je Tätigkeitsbereich (inkl. Flex), Regeln fix/linear mit Sockel, aus Pauschale oder zusätzlich, Ämter und Kustodien mit Soll, Teilnahme mit Abweichung. | MUSS | Berufsauftrag · ST-B* | Im Test |
| STF-F-12 | Ressourcen mit Budget (Eingabe oder berechnet), Bedarf, Verplant, Saldo und Posten; Sicht Schulleitung / Schulverwaltung / Vergleich. | MUSS | Ressourcen · ST-R* | Im Test |
| STF-F-13 | Budget-Sperre durch die Schulverwaltung; gesperrte Ressourcen nur noch mit Recht änderbar. | SOLL | Ressourcen | Im Test |
| STF-F-14 | Freigabe des Pensums je Person und als Sammelfreigabe; der Stand wird eingefroren, Änderungen danach werden erkannt und angezeigt (Vergleich). | MUSS | Freigaben · ST-F* | Im Test |
| STF-F-15 | Anstellung durch die Schulverwaltung als «erledigt» mit Rückmeldung; Verlauf aller Schritte. | MUSS | Freigaben | Im Test |
| STF-F-16 | Pensenumfrage: einladen, erinnern, ausfüllen (Weiterbeschäftigung, Wunschpensum, Stufen, Fächer, KLP, Wünsche, Sperrzeiten, freie Tage), einreichen, in die Planung übernehmen. | SOLL | Pensenumfrage | Im Test |
| STF-F-17 | Stellvertretungen: Ausfall mit Grund, Dauer, WL, Vertretung, Finanzierung, Status; Tagesrapport der gehaltenen Lektionen; Meldung an den Kanton. | SOLL | Stellvertretungen | Im Test |
| STF-F-18 | Mutationen während des Schuljahrs (Teamteaching, Teilung) mit Begründung und Finanzierung. | SOLL | Stellenplan | Im Test |
| STF-F-19 | Gespräche (Probezeit, MAB, Unterrichtsbesuch …) planen, Formular vorbereiten, dokumentieren, für die Person freigeben. | SOLL | Personaldossier | Im Test |
| STF-F-20 | Personaldossier mit Kategorien und Vorlagen; Dokumente in der Ablage, im Dossier nur Verweis. | SOLL | Personaldossier | Im Test |
| STF-F-21 | Tagesstrukturen: Angebote je Wochentag mit Zeiten und Anmeldungen, Bedarf nach Betreuungsschlüssel und Mindestbesetzung, Freigabe. | KANN | Tagesstrukturen · ST-K* | Im Test |
| STF-F-22 | Jahresablauf mit Fristen; Fristen erscheinen als Termine in `planner`, Abläufe laufen in `flow`. | SOLL | Abläufe | In Arbeit (`planner` im Test, `flow` fehlt) |
| STF-F-23 | Export der Planung (Excel) und Befüllen des VZE-Tools des Volksschulamts im Original (nur Eingabezellen). | MUSS | VZE-Tool (VSA) | Im Test |
| STF-F-24 | Hilfe mit LPG, LPVO, VVO; Verweise aus Regeln und Parametern führen zur Bestimmung (Quelle künftig EduKSX-Codex). | SOLL | Hilfe und Gesetze · ST-L11 | Im Test (eigene Kopie bis `codex`) |
| STF-F-25 | Mehrere Schulen und Schuljahre je Mandant; Planung ins Folgejahr übernehmen (Klassen aufsteigen, Personen, Gefässe). | MUSS | Kopfzeile (Schule, Schuljahr) | Im Test |

### 5.2 Nicht fachlich

| ID | Anforderung | Priorität | Status |
| --- | --- | --- | --- |
| STF-NF-01 | Rollen Schulleitung, Schulverwaltung, Leitung Tagesstrukturen, Mitarbeitende (eigene Umfrage, eigenes Pensum), Administration; Rechte als Matrix (Abschnitt 6). | MUSS | Im Test |
| STF-NF-02 | Anmeldung nach KONZEPT-ANMELDUNG: Passkey für Erwachsene, vor dem Echtbetrieb OIDC mit dem Mandanten der Schule. | MUSS | In Arbeit (Passwort mit zweitem Faktor und Passkey im Test; Passkey-Pflicht kommt mit EduKSX-Core, OIDC fehlt) |
| STF-NF-03 | Änderungsprotokoll auf Feldebene; Einsichtsprotokoll für Personaldossier und Gespräche. | MUSS | Im Test |
| STF-NF-04 | Gleichzeitiges Arbeiten mit Konflikterkennung (ETag/If-Match, `version`). | MUSS | Im Test |
| STF-NF-05 | Berechnungen (VZE, Pensum, Saldo) serverseitig und deterministisch; gleiche Eingaben → gleiche Ergebnisse wie im Prototyp (Referenztests). | MUSS | Im Test |
| STF-NF-06 | Antwortzeit Übersichten < 1 s bei 100 Personen / 30 Klassen; Berechnung Stellenplan < 300 ms. | SOLL | Im Test (105 Personen, 30 Klassen: Seiten 0.1 bis 0.5 s, Stellenplan 0.15 s) |
| STF-NF-07 | Barrierefreiheit WCAG 2.1 AA; CI MarKusSXCH; hell/dunkel. | MUSS | Im Test |
| STF-NF-08 | Datenhaltung in der Schweiz; Mandantentrennung technisch durchgesetzt (Row-Level-Security). | MUSS | In Arbeit (Trennung in der Anwendung mit Test über zwei Schulgemeinden; Row-Level-Security **ZU PRÜFEN**: Prototyp und Entscheid DB-E5 in EduKSX-Architektur stehen aus) |
| STF-NF-09 | Begriffe über EduKSX-Glossary (feste Version mit Prüfsumme). | SOLL | Im Test (in Produktion aus bis zur Datenschutzprüfung) |

## 6. Umsetzung

- **Berechnungskern** (VZE, Pensum, Berufsauftrag, Ressourcen, Prüfregeln) als reine Funktionen auf dem Server, mit Referenztests
  gegen die Testdaten des Prototyps ([`app.js`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/einsatzplanung/assets/app.js)).
- **Parameter je Schuljahr**, nie überschrieben: Frühere Berechnungen bleiben gleich.
- **VZE-Tool:** Zellbelegung je Version (ab 2.19) in [`vze-tool.js`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/einsatzplanung/assets/vze-tool.js).
- **Berechnungsregeln:** Semesterfächer zählen halb, Halbklassen verdoppeln die Lektionen der Lehrpersonen, ein Faktor am Einsatz
  geht dem Standard vor.
- **Folgejahr:** Klassen steigen auf, Personen und Gefässe werden übernommen, Zuteilungen auf Wunsch.

### Stand der Umsetzung (2026-12-24)

- Eine Planung ist eine Zeile in `staffing_plans`: eine Schule in einem Schuljahr. Klassen, Einsätze und Personen hängen daran.
- Die Ansichten im Abschnitt «Daten» sind Funktionen in `app/Planning/`, nicht Ansichten der Datenbank: eine Quelle für Seiten,
  API, Freigaben und Tests.
- Gespräche und Dossiereinträge tragen eine Schule (`school_id`). Nur deren Schulleitung sieht sie, auch wenn die Person an zwei
  Schulen arbeitet. Das eigene Dossier führt niemand selbst.
- Das VZE-Tool wird im Browser befüllt. Die Datei verlässt den Rechner nicht.

### Daten

| Bereich | Tabellen | Hinweis |
|---|---|---|
| Grundlagen | `planning_parameters`, `planning_parameter_age_bands`, `staffing_plans`, `staffing_plan_coordinations`, `subjects`, `lesson_tables`, `lesson_table_subjects`, `deadlines` | Parameter je Schuljahr, nie überschreiben |
| Personen | `staff_members`, `staff_member_subjects` | Verweis auf `users` (Personenreferenz); Geburtsdatum nur dort, wo das Altersband es braucht |
| Unterricht | `classes`, `class_teachers`, `assignments`, `assignment_allocations`, `resources` | ein Einsatz = ein Gefäss der Planung |
| Berufsauftrag | `job_duties`, `job_duty_participants` | Stunden je Person berechnet |
| Freigaben | `releases` (Stand als JSON eingefroren), `planning_events` | Vergleich Stand ↔ aktuell |
| Umfrage, Stellvertretung | `workload_surveys`, `survey_questions`, `workload_survey_answers`, `absences`, `absence_reports`, `mid_year_changes` | |
| Dossier | `staff_reviews`, `dossier_categories`, `dossier_templates`, `dossier_entries` | besonders schützenswert, Einsichtsprotokoll |
| Tagesstrukturen | `care_offerings` | |
| Ansichten | `staff_member_totals`, `resource_usages`, `assignment_open_amounts` | Grundlage für Übersichten |

### API

[`openapi.json`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/staffing/openapi.json) (API-Standard 1.2): Ressourcen unter `/api/v1/org/…` (Liste, Anlegen, Lesen, Ändern,
Löschen in den Papierkorb) und Fachaktionen – `GET …/staffing-plans/{id}/calculation`, `POST …/budget-lock`,
`GET …/staff-members/{id}/workload`, `GET …/workloads`, `GET …/checks`, `GET …/matrix`,
`POST …/staff-members/{id}/release`, `POST …/releases/bulk`, `POST …/releases/{id}/employment`,
`GET …/releases/{id}/comparison`, `POST …/workload-surveys/invitations`, `POST …/absences/{id}/reports`,
`POST …/exports/vze-tool`; für die Person selbst `GET /api/v1/me/workload-survey` und `…/submission`.
Ereignisse (Webhooks): `staffing.release.created`, `staffing.release.employed`, `staffing.release.changed`.

### Rechte

| Recht (Scopes) | Schulleitung | Schulverwaltung | Leitung TS | Mitarbeitende | Administration |
|---|---|---|---|---|---|
| Lesen – `staffing:*.read` | ✓ | ✓ | ✓ (TS) | nur eigene Daten | ✓ |
| Planen – `staffing:{classes,assignments,job-duties,resources,staff-members,…}.write` | ✓ | – | – | – | – |
| Freigeben – `staffing:releases.write` | ✓ | – | – | – | – |
| Anstellen – `staffing:releases.admin` | – | ✓ | – | – | – |
| Parameter – `staffing:planning-parameters.write`, `staffing:staffing-plans.write` | – | ✓ | – | – | ✓ |
| Dossier – `staffing:{staff-reviews,dossier-entries}.read/.write` | ✓ (eigene Schule) | ✓ (Anstellung) | – | eigene, freigegebene | – |
| Umfrage – `staffing:workload-surveys.write` (eigene über `/api/v1/me/…`) | – | – | – | eigene | – |
| Tagesstrukturen – `staffing:care-offerings.write` | – | – | ✓ | – | – |

### Schnittstellen

| Partner | Richtung | Inhalt |
| --- | --- | --- |
| `connect`, `registry` | ← | Personen, Klassen, Schuljahr; Schülerzahlen |
| `planner` | ↔ | Fristen als Termine, freie Tage |
| `flow` | ↔ | «Anstellung genehmigt», «Pensum geändert» starten Abläufe; Freigaben und Erinnerungen |
| `time` | → | Soll-Arbeitszeit aus dem freigegebenen Pensum |
| `timetable` | → | Lektionen je Person, Stellvertretungen, Sperrzeiten (ZU PRÜFEN) |
| `sign` | ↔ | Unterschriften für Stellvertretungen und Gespräche; Signaturstufe ZU PRÜFEN |
| `codex` | ← | Gesetzestexte für die Hilfe statt eigener Kopie |
| Lohn- und Personalsysteme, Kanton | → | Pensen und Meldungen, nur über EduKSX-Connectors (ZU PRÜFEN) |

Ident hat bereits eine Schnittstelle namens `access/staffing` (Besetzung von Rollen). Sie hat mit diesem Modul nichts zu tun.

### Datenschutz

Personaldossier, Gespräche und Ausfälle sind besonders schützenswert: nur zuständige Personen, jede Einsicht wird protokolliert,
Ausfallgrund nur als Kategorie. Folgenabschätzung bzw. Vorabkontrolle ist ein fester Schritt vor dem Echtbetrieb (DZ8).

## 7. Prüfpunkte vor dem Echtbetrieb

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| STF-P-01 | Alle kantonalen Parameter des ersten Schuljahrs mit Originaldokument (Weisung VZE, LPVO, VSV) abgeglichen und mit Quelle hinterlegt. | Fachlich | Offen |
| STF-P-02 | Referenztests: Stellenplan, Pensen, Ressourcen und Prüfregeln liefern für die Testdaten des Prototyps dieselben Werte. | Tests | Im Test |
| STF-P-03 | VZE-Tool des VSA (aktuelle Version) per Rundreise geprüft: einlesen, leeren, befüllen, neu berechnen, vergleichen. | Fachlich | In Arbeit (Rundreise mit dem Muster geprüft, Original der Schule offen) |
| STF-P-04 | Freigabe friert den Stand ein; jede Änderung danach wird erkannt und der Schulverwaltung gemeldet. | Tests | Im Test |
| STF-P-05 | Rechte-Matrix getestet: Mitarbeitende sehen nur eigene Daten; Dossier nur mit `staffing:dossier`; Einsichtsprotokoll schreibt jeden Zugriff. | Sicherheit | Im Test |
| STF-P-06 | Aufbewahrungs- und Löschfristen für Personaldossier, Gespräche, Umfragen und Ausfälle festgelegt (Archivgesetz, Personalrecht) und umgesetzt. | Datenschutz | In Arbeit (Löschlauf umgesetzt, Fristen ZU PRÜFEN) |
| STF-P-07 | Gesundheitsangaben (Ausfallgrund Krankheit/Unfall) nur als Kategorie, keine Diagnosen; Zugriff eingeschränkt. | Datenschutz | Im Test |
| STF-P-08 | Folgejahr-Übernahme mit einer Pilotschule durchgespielt. | Fachlich | Offen |
| STF-P-09 | Ereignis der Freigabe von `flow` und `time` empfangen und verarbeitet. | Schnittstellen | Offen |
| STF-P-10 | Pilot mit mindestens einer Sekundarschule über eine vollständige Planungsrunde (Umfrage bis Anstellung). | Abnahme | Offen |

Gemeinsame Prüfpunkte aller Module:

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| G-01 | Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nach IDG Kanton Zürich geprüft; Verzeichnis der Bearbeitungstätigkeiten nachgeführt. | Datenschutz | Offen |
| G-02 | ISDS-Konzept (Schutzbedarf, Massnahmen) erstellt; Personendaten nur so viele wie nötig (Datenminimierung). | Datenschutz | Offen |
| G-03 | Datenhaltung und Sicherungen in der Schweiz; Auftragsbearbeitungsvertrag mit dem Betreiber. | Datenschutz | Offen |
| G-04 | Aufbewahrungs- und Löschfristen je Tabelle festgelegt (Archivgesetz, Personalrecht), Löschung bzw. Anonymisierung automatisiert. | Datenschutz | In Arbeit |
| G-05 | Anmeldung nach KONZEPT-ANMELDUNG umgesetzt: Passkey für Erwachsene (AN13), vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12), Ident als weiterer Anbieter; zwei Notfallkonten. | Sicherheit | In Arbeit |
| G-06 | Mandantentrennung technisch durchgesetzt (Row-Level-Security o. ä.) und mit Tests über zwei Mandanten belegt. | Sicherheit | In Arbeit (Test über zwei Mandanten da, Row-Level-Security siehe STF-NF-08) |
| G-07 | Rechte-Matrix umgesetzt und je Rolle automatisiert getestet (positiv und negativ). | Sicherheit | Im Test |
| G-08 | Änderungsprotokoll (wer, wann, alt/neu) für alle fachlichen Tabellen; Protokolle manipulationssicher und mit Frist. | Sicherheit | Im Test |
| G-09 | Sicherheitsprüfung (OWASP ASVS Stufe 2, Penetrationstest) ohne offene hohe Befunde; CodeQL und Abhängigkeitsprüfung grün. | Sicherheit | Offen |
| G-10 | OpenAPI-Beschreibung vollständig, Konformitätstests gegen die laufende API grün (Fehlerformat, ETag/If-Match, Seiten). | Schnittstellen | Im Test |
| G-11 | Ereignisse an andere Module beschrieben, mit Wiederholung bei Ausfall und Idempotenz. | Schnittstellen | In Arbeit |
| G-12 | Barrierefreiheit WCAG 2.1 AA geprüft (Tastatur, Screenreader, Kontrast, Status nicht nur über Farbe). | Bedienung | In Arbeit (axe ohne Befund, Screenreader offen) |
| G-13 | Auftritt nach CI MarKusSXCH; keine Fremd-/Herstellernamen; Begriffe über EduKSX-Glossary. | Bedienung | Im Test |
| G-14 | Sicherung und Wiederherstellung getestet; RTO/RPO dokumentiert und eingehalten. | Betrieb | Offen |
| G-15 | Überwachung (Verfügbarkeit, Fehler, Laufzeiten) ohne Personendaten in Protokollen; Betriebshandbuch vorhanden. | Betrieb | Offen |
| G-16 | Datenübernahme aus Prototyp bzw. Altsystem getestet; Testdaten des Prototyps nicht in der Produktion. | Betrieb | Offen |
| G-17 | Abnahme durch Projektverantwortliche:r mit Pilotschule; Schulung und Hilfetexte bereit. | Abnahme | Offen |

## 8. Offene Punkte

| Punkt | Verbindlichkeit | Status |
| --- | --- | --- |
| Wer pflegt die kantonalen Parameter und prüft sie gegen die Originale? Zentral: Vorbereitet mit Quelle aus den Originalen, geprüft und freigegeben durch Projektverantwortliche:r, für alle Schulen gleich | BESCHLOSSEN 2026-12-28 | Offen (Originale fehlen, #3) |
| Hosting des Pilots: Infomaniak (Schweiz), bestehender Server; zuerst Test mit erfundenen Daten (#32), Vertrag offen | BESCHLOSSEN 2026-12-28 | In Arbeit |
| Anmeldung über den Mandanten der Schule (OIDC) erst nach dem Pilot; der Pilot nutzt Passwort mit zweitem Faktor oder Passkey. Weicht von G-05 (vor dem Echtbetrieb) nur für den Pilot ab | BESCHLOSSEN 2026-12-28 | Offen |
| Abkürzungen aus EduKSX-Glossary in Produktion aus, bis Hosting und Datenschutz des Glossars geklärt sind | BESCHLOSSEN 2026-12-28 | Erledigt 🟢 |
| Lektionentafel der 3. Sek aus dem Original nachtragen | ZU PRÜFEN | Offen |
| Frist Stellenplan: 1. März (LPVO) oder 15. Februar (Weisung) | ZU PRÜFEN | Offen |
| Umrechnung Wochenstunden (1 WStd = Schulwochen × 1 h) und 100 % = 1'890 h | ZU PRÜFEN | Offen |
| Lineare Gefässe: «Sockel bis» und «Gesamte Zeit ab» in Lektionen oder Beschäftigungsgrad? | ZU PRÜFEN | Offen |
| Berechnung der Tagesstrukturen mit Betreuungsleitungen abstimmen (ST-K6) | OFFEN | Offen |
| Welche Daten gehen elektronisch an den Kanton, in welchem Format? | ZU PRÜFEN | Offen |

## 9. Quellen

| Was | Wo |
| --- | --- |
| Klickbarer Prototyp | <https://markuskeller8200.github.io/EduKSX-Prototyp/einsatzplanung/> |
| Code und README des Prototyps | [`prototypen/einsatzplanung`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/tree/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/einsatzplanung) |
| Pflichtenheft (Ausgangslage dieses Konzepts) | [`docs/umsetzung/staffing/PFLICHTENHEFT.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/staffing/PFLICHTENHEFT.md) |
| Datenbankstruktur (SQL) | [`docs/umsetzung/staffing/datenbank.sql`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/staffing/datenbank.sql) |
| API-Beschreibung (OpenAPI) | [`docs/umsetzung/staffing/openapi.yaml`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/staffing/openapi.yaml) |
| Fachregeln (Original) | [`ANFORDERUNGEN.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/einsatzplanung/ANFORDERUNGEN.md) |
| Konventionen Datenbank und API | [`docs/umsetzung/README.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/README.md) |

Die Links zeigen auf den Stand 68d93d2 vom 17.12.2026. SQL und OpenAPI sind bewusst nur verlinkt, damit es keine zweite Fassung
gibt; sie kommen erst mit dem Grundgerüst als Migrationen und `openapi/staffing-v1.json` in dieses Repository. Dazu ausgewertet:
die Chats des Projekts «EduKSX-Prototyp» bis 15.12.2026.

## 10. Verlauf

- 2026-12-28: Per Kachel entschieden: Mehrferien je Schule einschaltbar (ST-E6), kantonale Werte zentral, Hosting bei einem Schweizer
  Anbieter, OIDC nach dem Pilot, E-Mail bei Änderungen am Konto, Glossary in Produktion aus, PHP 8.6.
- 2026-12-24: Offene Issues umgesetzt (Auftrag im Chat): Kredit bei Zunahme (ST-Z10), eigene Fragen (ST-H5), Vorschläge für
  Stellvertretungen (ST-J6), VZE-Tool für Kindergarten und Primarstufe mit Übernahme (ST-Z26 teilweise), Fristen an `planner`,
  Soll-Arbeitszeit in der API (ST-G3).
- 2026-12-24: SF7 bis SF9 per Kachel entschieden, wie umgesetzt.
- 2026-12-24: Modul umgesetzt (Auftrag im Chat), Status je Anforderung nachgeführt.
- 2026-12-24: Aus EduKSX-Planner in dieses eigene Repository verschoben (Entscheid von Markus); SF5 ersetzt.
- 2026-12-24: Konzeptentwurf aus Prototyp 0.2.3, Pflichtenheft, Anforderungen und Chats zusammengeführt; SF5 per Kachel entschieden.
