# Nachweis ISMS – Modul `staffing`

Für das ISMS der Schule (Leitfaden Informationssicherheit in Volksschulen) nach
[KONZEPT-DATENSCHUTZ-ZH](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DATENSCHUTZ-ZH.md)
§6 (DZ5); Vorlage: Teil D von
[AUFTRAGSBEARBEITUNG-ZH.md](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/vorlagen/AUFTRAGSBEARBEITUNG-ZH.md).
Arbeitshilfe, keine Rechtsberatung.

Stand: 2026-12-24 · Modulversion: 0.1.0 (in Entwicklung) · Höchste Stufe Kanton ZH: vertraulich · Verantwortlich: offen

| Anforderung | Erfüllt durch das Modul | Erfüllt durch den Betrieb | Aufgabe der Schule | Status |
| --- | --- | --- | --- | --- |
| Zugriffsschutz | Rollen und Rechte je Schule ([ROLLEN-RECHTE.md](ROLLEN-RECHTE.md)), zweiter Faktor | Härtung, HTTPS | Rollen und Schulen zuweisen, Austritte sperren | In Arbeit |
| Protokollierung | Sicherheitsprotokoll, Einsicht in Gespräche und Dossier, Änderungsverlauf | Aufbewahrung | Protokolle kontrollieren | In Arbeit |
| Datensicherung | Kopie vor dem Start (SQLite) | Sicherung und Test der Wiederherstellung | – | Offen |
| Löschung und Archiv | täglicher Löschlauf nach Frist | – | Fristen und Archivangebot festlegen | In Arbeit |
