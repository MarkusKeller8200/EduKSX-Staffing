# Verzeichnis der Bearbeitungen – Modul `staffing`

Nach der [Modulvorlage](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-MODULVORLAGE.md) 4.3.
Arbeitshilfe, keine Rechtsberatung.

Stand: 2026-12-24 · Modulversion: 0.1.0 (in Entwicklung) · Geprüft durch Fachperson: offen

## 1. Angaben zum Modul

| Feld | Inhalt | Status |
|---|---|---|
| Modul | `staffing`, EduKSX-Staffing | Im Test |
| Betriebsart | eine Instanz je Schulgemeinde | Im Test |
| Verantwortliche | die Schule bzw. Gemeinde als öffentliches Organ | Offen |
| Auftragsbearbeitungsvertrag | mit dem Betreiber des Servers | Offen |
| Anwendbares Recht | IDG (Kanton Zürich) | Im Test |
| Höchste Datenklasse | besonders schützenswert (Gespräche, Dossier, Ausfälle) | Im Test |
| Folgenabschätzung | ja, siehe [Entwurf](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) | Offen |
| Datenort | Schweiz, Anbieter und Standort | Offen |

## 2. Bearbeitungen

Aus dem Datenkatalog `app/Data/StaffingTables.php` (`purposes`). Betroffen sind immer Mitarbeitende. Rechtsgrundlage: LPG und LPVO des
Kantons Zürich, für die Anmeldung die Informationssicherheit nach IDG (beides **ZU PRÜFEN**). Die Operationen je Tabelle stehen in
[`openapi/staffing-v1.json`](../openapi/staffing-v1.json).

| Zweck | Datenkategorien | Tabellen | Empfänger | Frist (ZU PRÜFEN) | Status |
|---|---|---|---|---|---|
| Stellen, Klassen und Einsätze planen | Name, Funktion, Geburtsdatum, Pensum, Einsätze (vertraulich) | `staffing_plans`, `staff_members`, `classes`, `assignments`, `job_duties`, `resources`, `care_offerings`, `mid_year_changes` | Schulleitung der Schule, Schulverwaltung | 10 Jahre nach Ende des Schuljahrs | Im Test |
| Pensen freigeben und anstellen | eingefrorenes Pensum | `releases`, `planning_events` | Schulleitung, Schulverwaltung, eigene Person | 10 Jahre nach Ende des Schuljahrs | Im Test |
| Wünsche zum Pensum erheben | Wünsche, Sperrzeiten, freie Tage, Antworten auf eigene Fragen | `workload_surveys`, `workload_survey_answers`, `survey_questions` | eigene Person, Schulleitung | 2 Jahre nach Ende des Schuljahrs | Im Test |
| Ausfälle vertreten und melden | Zeitraum, Kategorie des Grunds (besonders schützenswert) | `absences`, `absence_reports` | Schulleitung, Schulverwaltung | 5 Jahre nach dem Ende | Im Test |
| Personalführung | Gespräche, Beurteilungen, Dossiereinträge (besonders schützenswert) | `staff_reviews`, `dossier_categories`, `dossier_templates`, `dossier_entries` | Schulleitung der Schule; Schulverwaltung nur Anstellung und Freigegebenes | je Kategorie, sonst 10 Jahre nach der letzten Planung | Im Test |
| Anmelden und Rechte | Name, E-Mail, Rolle, zweiter Faktor (verschlüsselt), Passkeys (öffentlicher Schlüssel, Bezeichnung) | `users`, `school_assignments`, `auth_passkeys` | Administration | 90 Tage nach der Sperre, sobald Planung und Dossier gelöscht sind | Im Test |
| Ereignisse melden | nur Kennungen | `outbox_events` | künftig EduKSX-Connect | 30 Tage | Im Test |

## 3. Bekanntgaben und Unterauftragnehmer

| Empfänger | Zweck | Daten | Grundlage | Status |
|---|---|---|---|---|
| Volksschulamt | VZE-Tool, durch die Schule selbst eingereicht | Klassen, Stellen, Namen der Klassenlehrpersonen soweit das Tool sie verlangt | LPVO (ZU PRÜFEN) | Im Test |
| EduKSX-Glossary, nur wenn eingeschaltet | Abkürzungen erklären | IP-Adresse und Herkunft, keine Inhalte | ZU PRÜFEN | Offen |
| Betreiber des Mailservers, nur wenn eingerichtet | Hinweis bei Änderungen am Konto | E-Mail-Adresse, Zeitpunkt, kurzer Text ohne Einzelheiten | Vertrag | Offen |
| Betreiber des Servers | Betrieb, Sicherung | alle, verschlüsselt übertragen | Vertrag | Offen |

Weitere Empfänger gibt es nicht.

## 4. Massnahmen

| Massnahme | Status |
|---|---|
| Rechte je Schule, Prüfung auf dem Server ([ROLLEN-RECHTE.md](ROLLEN-RECHTE.md)) | Im Test |
| Zweiter Faktor für alle Rollen ausser Mitarbeitende | Im Test |
| Protokoll jeder Einsicht in Gespräche und Dossier, Änderungsverlauf je Feld | Im Test |
| Mandantentrennung in der Datenbank | Offen (#8) |
| Sicherung und Wiederherstellung mit RPO und RTO | Offen |

## 5. Rechte der Betroffenen

| Recht | Umsetzung | Status |
|---|---|---|
| Auskunft | `GET /api/v1/me/export` bzw. «Konto»; nicht Freigegebenes als Anzahl | Im Test |
| Berichtigung | Schulleitung oder Schulverwaltung | Im Test |
| Löschung | täglicher Löschlauf nach Frist | Im Test |
| Einschränkung | noch nicht vorgesehen | Offen |

## 6. Verlauf

- 2026-12-28: Mailserver als Empfänger ergänzt.
- 2026-12-24: angelegt, Angaben der Schule fehlen.
