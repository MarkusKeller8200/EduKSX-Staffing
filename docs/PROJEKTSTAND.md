# EduKSX-Staffing – Projektstand

> Stand 2026-12-28: Das Konzept ist umgesetzt und im Test, Version 0.1.0 ist das erste Release. Als Nächstes kommt der Test durch Markus Keller.
> Für den Echtbetrieb fehlen die Prüfpunkte in Kapitel 7 des Konzepts, vor allem der Abgleich der
> kantonalen Werte mit den Originalen.

## Umgesetzt

| Bereich | Status | Anforderungen |
| --- | --- | --- |
| Vorgaben je Schuljahr, Lektionentafeln, Stellenplan mit Rechnungsweg | Im Test | STF-F-01 bis 03 |
| Klassen, Einsätze, Zuteilung, Matrix | Im Test | STF-F-04 bis 08 |
| Personen, Pensen, Berufsauftrag, Prüfregeln | Im Test | STF-F-09 bis 11 |
| Ressourcen, Budget-Sperre, Freigabe, Vergleich, Anstellung | Im Test | STF-F-12 bis 15 |
| Pensenumfrage, Stellvertretungen, Mutationen, Tagesstrukturen | Im Test | STF-F-16 bis 18, 21 |
| Gespräche und Personaldossier mit Einsichtsprotokoll | Im Test | STF-F-19, 20 |
| Jahresablauf, Fristen an `planner` | In Arbeit (`flow` fehlt) | STF-F-22 |
| Kredit bei Zunahme, eigene Fragen, Vorschläge für Stellvertretungen | Im Test | ST-Z10, ST-H5, ST-J6 |
| Excel-Export, VZE-Tool | Im Test (Kindergarten und Primarstufe noch mit dem Original vergleichen) | STF-F-23 |
| Hilfe und Gesetze, mehrere Schulen, Folgejahr | Im Test | STF-F-24, 25 |
| Passkeys, Hinweis bei Änderungen am Konto, Nachweis der Löschung | Im Test | STF-NF-02, Auflagen 9, 12, 17, 21 |
| Listen zum Drucken, Abkürzungen aus EduKSX-Glossary | Im Test | ST-G2, STF-NF-09 |
| Mehrferien als Ressource, E-Mail bei Änderungen am Konto, PHP 8.6 | Im Test | ST-E6, Auflage 12, #19 |
| Docker, Skript fürs lokale Deployment | Im Test | – |

## Offen bzw. geplant

| Meilenstein | Issues | Status |
| --- | --- | --- |
| 0.1.0 – Grundgerüst und Planung | #2 Blueprint und Grundgerüst, #4 Entscheide SF7 bis SF9, #12 Konformität, #17 Meilensteine, #19 Dependabot-Updates, #25 UI 0.18.0 | Erledigt 🟢 |
| 0.2.0 – Anmeldung und Anbindung | #3 kantonale Werte, #5 Datenschutz, #22 Sicherung und Überwachung | Offen |
| 0.2.0 – Anmeldung und Anbindung | #32 Betrieb bei Infomaniak, zuerst Test | In Arbeit |
| 0.2.0 – Anmeldung und Anbindung | npm-Updates (PR #29) | Offen |
| 0.2.0 – Anmeldung und Anbindung | #6 OIDC nach dem Pilot (Passkeys im Test), #7 `connect`, `flow`, `sign`, #8 Row-Level-Security (wartet auf Entscheid DB-E5), #9 weitere Blätter des VZE-Tools, #10 ST-H6, ST-K6 | Offen |

## Technik

- **Berechnung** `app/Planning/`: reine Funktionen für VZE, Pensum, Berufsauftrag, Ressourcen und Prüfregeln. `ReferenceTest`
  vergleicht sie mit den Werten des Prototyps (`tests/fixtures/reference.json`, erzeugt mit `scripts/referenzwerte.mjs`).
- **Ressourcen** `app/Api/Definitions.php`: Felder, Rechte und Sichtbarkeit je Ressource. Daraus entstehen API, Formulare und
  OpenAPI. Schreiben läuft über `RecordWriter`, die Sichtbarkeit je Schule über `SchoolAccess`.
- **Freigaben** `app/Services/Releases.php`: eingefrorener Stand als JSON, jede Änderung an der Planung wird damit verglichen.
- **VZE-Tool und Excel:** `resources/js/vze/` füllt im Browser, `app/Workbook/` schreibt den Export.
- **Datenkatalog** `app/Data/StaffingTables.php`: Bezeichnung und Datenklasse jeder Spalte, Zwecke und Fristen.
- **Datenbank:** SQLite oder PostgreSQL 18.
- **Prüfen:** `composer ci:check`, `npm test`, `node scripts/barrierefreiheit.mjs <Adresse>`. Hilfebilder:
  `node scripts/hilfe-bilder.mjs`.
