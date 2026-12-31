# Datenschutz – EduKSX-Staffing

Arbeitsgrundlage für den Datenschutz in diesem Projekt (aus der Start-Checkliste des GitHub-Blueprints). Sie hält
fest, was zu klären ist – sie ist **keine Aussage, dass das Projekt datenschutzkonform ist**. Jeder Punkt startet mit
Status **OFFEN** und wird erst nach Klärung durch Projektverantwortliche:r auf **BESCHLOSSEN** gesetzt (mit Datum und
Quelle bzw. Entscheid).

| Grundlage         | Wert                    |
| ----------------- | ----------------------- |
| Daten             | besonders schützenswert |
| Schutzbedarf      | vertraulich             |
| Anwendbares Recht | IDG (Kanton Zürich)     |

Werte ändern: `[datenschutz]` in `.github/blueprint.toml`.

> **DSFA bzw. Vorabkontrolle:** Wegen besonders schützenswerter Daten ist zu klären, ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist – dazu gibt es das Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären».

## 1. Datenfluss

**Status: OFFEN**

Vorschlag aus der Umsetzung vom 24.12.2026, zu bestätigen durch Projektverantwortliche:r. Zweck sind Stellen- und
Einsatzplanung, Anstellung und Personalführung. Schülerinnen und Schüler kommen nur als Zahl vor.

| Quelle | Daten | Ablage | Empfänger | Status |
| --- | --- | --- | --- | --- |
| Schulleitung | Funktion, Geburtsdatum (Altersentlastung), Pensum, Einsätze, Ämter | Datenbank der Schule | Schulverwaltung; die Person nach der Freigabe | Im Test |
| Mitarbeitende | Pensenumfrage: Wünsche, Sperrzeiten, freie Tage, Antworten auf eigene Fragen der Schule (nicht zu Gesundheit, Familie, Religion oder Politik) | Datenbank der Schule | Schulleitung | Im Test |
| Schulleitung, Schulverwaltung | Ausfälle: Zeitraum und Kategorie, nie eine Diagnose | Datenbank der Schule | Schulleitung, Schulverwaltung | Im Test |
| Schulleitung | Gespräche, Dossiereinträge mit Verweis auf die Ablage | Datenbank der Schule | Schulverwaltung nur Anstellung und Freigegebenes; die Person nur Freigegebenes | Im Test |
| Anwendung | Planung als Excel, ohne Geburtsdaten und Bemerkungen | Rechner der Person | Schulleitung, Schulverwaltung | Im Test |
| Schulverwaltung | Fristen: Datum, Titel, Stand, ohne Namen | Datenbank der Schule | EduKSX-Planner, wenn angebunden | Im Test |
| Anwendung | E-Mail «Ihr Konto wurde geändert», ohne Namen, Art der Änderung und Link; Adresse bis zum Versand verschlüsselt in der Warteschlange, nach einem Fehlschlag höchstens 30 Tage | Mailserver der Schule oder eines Anbieters mit Vertrag | eigene Person | Im Test |
| VZE-Tool | Planungszahlen je Klasse | nur im Browser, die Datei verlässt den Rechner nicht | Volksschulamt durch die Schule | Im Test |

Hosting des Pilots: Infomaniak, Schweiz (Entscheid 2026-12-28). Offen: Vertrag mit dem Anbieter und zwischen Schule und Betreiber,
Verzeichnis der Bearbeitungstätigkeiten.

## 2. Aufbewahrung und Löschung

**Status: OFFEN**

`staffing:loeschfristen` läuft täglich, der letzte Lauf steht unter «System». Die Fristen sind Vorgaben und **ZU PRÜFEN**.

| Datenart | Frist | Status |
| --- | --- | --- |
| Planung, Freigaben, Verlauf | 10 Jahre nach Ende des Schuljahrs (`STAFFING_RETENTION_PLAN_YEARS`) | Im Test |
| Pensenumfragen | 2 Jahre nach Ende des Schuljahrs (`STAFFING_RETENTION_SURVEY_YEARS`) | Im Test |
| Ausfälle und Rapporte | 5 Jahre nach dem Ende (`STAFFING_RETENTION_ABSENCE_YEARS`) | Im Test |
| Gespräche und Dossier | je Kategorie, mindestens 5 Jahre; sonst 10 Jahre nach der letzten Planung der Person (`STAFFING_RETENTION_DOSSIER_YEARS`) | Im Test |
| Papierkorb | 90 Tage (`STAFFING_RETENTION_TRASH_DAYS`) | Im Test |
| Personen ohne Planung und Dossier | 90 Tage, wenn sie kein Konto haben oder es gesperrt ist | Im Test |
| Ereignisse (Outbox) | 30 Tage | Im Test |
| Sicherungen vor dem Start (nur SQLite) | 30 Tage | Im Test |
| Sicherungen des Servers | durch den Betrieb festzulegen | Offen |

## 3. Zugriffskonzept

**Status: OFFEN**

Rechte stehen in [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md) und werden bei jedem Aufruf auf dem Server geprüft.

| Punkt | Umsetzung | Status |
| --- | --- | --- |
| Anmeldung | Passwort, zweiter Faktor für alle Rollen ausser Mitarbeitende | Im Test |
| Schulen | Schulleitung und Leitung Tagesstrukturen sehen nur zugewiesene Schulen | Im Test |
| Gespräche und Dossier | nur die Schulleitung der Schule des Eintrags; niemand führt das eigene Dossier | Im Test |
| Heikle Schritte | erneute Bestätigung (Konten, Impressum) | Im Test |
| Einsicht in Gespräche und Dossier, Exporte | im Sicherheitsprotokoll | Im Test |
| Passkeys | freiwillig, zusätzlich zur Authenticator-App; gespeichert werden Bezeichnung, Kennung, zufällige Benutzerkennung, öffentlicher Schlüssel, Zähler, Transportwege, Synchronisierbarkeit, Tag der Einrichtung und der letzten Verwendung | Im Test |
| Passkey-Pflicht, OIDC der Schule, zwei Notfallkonten (G-05) | – | Offen |
| Abkürzungen aus EduKSX-Glossary | Der Browser lädt Script und Verzeichnis; das Glossary sieht IP-Adresse und Herkunft, keine Inhalte. In Produktion ab Werk aus | **ZU PRÜFEN** |

## 4. Drittanbieter und KI-Dienste

**Status: OFFEN**

Die Anwendung sendet keine Inhalte an Dritte und nutzt keine KI-Dienste. Ist EduKSX-Glossary eingeschaltet
(in Produktion ab Werk aus), lädt der Browser Script und Begriffe von dort; sonst lädt er nichts von fremden Servern. KI kam nur beim
Programmieren zum Einsatz, mit erfundenen Daten. Offen: Vertrag mit dem Betreiber des Servers (G-03).

## 5. Backups und Wiederherstellung

**Status: OFFEN**

Ablauf in [DEPLOY.md](DEPLOY.md). Offen: Ort, Verschlüsselung, Aufbewahrung und eine getestete Wiederherstellung (G-14).

## 6. Rechte der betroffenen Personen

**Status: OFFEN**

Auskunft: Export der eigenen Daten unter «Konto». Nicht Freigegebenes
nennt der Export als Anzahl, über die Herausgabe entscheidet die Schule. Berichtigung: Schulleitung oder Schulverwaltung. Löschung: nach Frist.
Information: Seite «Datenschutz» in der Anwendung. Offen: Besprechung mit den Mitarbeitenden (vor der ersten Umfrage).

## Entscheide

| Datum | Punkt | Entscheid | Quelle |
| ----- | ----- | --------- | ------ |
|       |       |           |        |
