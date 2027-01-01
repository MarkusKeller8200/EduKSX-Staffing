# Changelog – EduKSX-Staffing

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Geändert

- `eduksx/core` auf 0.19.0 (bisher 0.12.0-beta.12), mit zwei neuen, leeren Tabellen. Die Migrationen laufen beim Start.
- Docker-Image läuft ohne root und liegt signiert unter `ghcr.io/markuskeller8200/eduksx-staffing-app`.

### Sicherheit

- `egulias/email-validator` 4.0.7: SMTP-Befehle liessen sich über eine präparierte Adresse einschleusen. Dazu Updates für
  `league/commonmark`, `nesbot/carbon` und `nette/utils`.
- `vite-plus` 1.12.0 samt Vite-Alias: Einstellungen einer Paketquelle konnten beim Bauen fremden Code ausführen.

## [0.1.0] – 2026-12-28

Erste Version, zum Testen mit erfundenen Daten. Für den Echtbetrieb fehlen noch der Abgleich der kantonalen Werte mit den
Originalen (#3) und die Klärung mit der Datenschutzstelle (#5).

### Neu

- Stellenplan: Vollzeiteinheiten aus Schülerzahl, Sozialindex und kantonalen Vorgaben, mit Rechnungsweg und Rechtsgrundlage.
- Planung: Klassen mit Lektionentafel, Einsätze in vier Gruppen, Zuteilung an mehrere Personen, Matrix Klasse, Fach, Lehrperson,
  Pensen, Berufsauftrag und Ressourcen mit Prüfregeln.
- Freigabe je Person oder gesammelt mit eingefrorenem Stand, erkannte Änderungen, Vergleich und Anstellung durch die
  Schulverwaltung.
- Abläufe: Jahresablauf, Pensenumfrage, Stellvertretungen mit Rapport, Mutationen und Tagesstrukturen.
- Gespräche und Personaldossier je Schule, mit Protokoll jeder Einsicht.
- VZE-Tool des Volksschulamts im Browser befüllen, nur in den Eingabezellen. Export der Planung als Excel.
- Anmelden und Bestätigen mit Passkey, zusätzlich zur Authenticator-App.
- Pensenübersicht und Präsenzliste zum Drucken, als PDF und im Excel.
- Stellenplan: neue Schülerzahl nach dem Stichtag mit möglichem Kredit aus dem Stellenpool.
- Pensenumfrage mit eigenen Fragen der Schule.
- Vorschläge für Stellvertretungen nach Pool, Fächern und freiem Pensum.
- VZE-Tool: Klassen von Kindergarten und Primarstufe; Schülerzahlen aus einer ausgefüllten Datei übernehmen.
- Fristen als Termine in EduKSX-Planner (`PLANNER_URL`, `PLANNER_TOKEN`), Soll-Arbeitszeit aus freigegebenen Pensen in der API.
- Abkürzungen in Erklärungen, Hilfe und Gesetzen aus EduKSX-Glossary, in Produktion ab Werk aus.
- Mehrere Schulen und Schuljahre, Übernahme ins Folgejahr, Papierkorb.
- Schnittstelle `/api/v1` mit OpenAPI 3.1, Darstellung unter `/api/docs` und Postman-Sammlung.
- Hilfe mit Bildern, durchsuchbare Gesetze (LPG, LPVO, VVO), Datenschutz, Einsatz von KI, Impressum, Versionen und Sitemap.
- Docker-Image und `scripts/deploy-lokal.sh` bzw. `.cmd`: Stand holen, zusammenführen, bauen und lokal als `eduksx-staffing`
  starten. `docker/compose.yaml` für einen Server mit PostgreSQL 18.
- Mehrferien als Ressource, je Schule einschaltbar: zählt nur den Mehrbedarf wegen höherem Ferienanspruch.

### Geändert

- PHP 8.6 statt 8.5 im Image und in den Prüfungen.
- Oberfläche auf `@eduksx/ui` 0.18.0 (vorher 0.13.0): Stile Campus, Bühne und Clay unter
  «Erscheinungsbild» (Titelschrift Space Grotesk selbst gehostet), Modul-Symbol und Kurzwörter in der eingeklappten
  Seitenleiste, Fusszeile mit den Pflichtlinks in fester Reihenfolge.

### Datenschutz

- Kurze E-Mail ohne Einzelheiten, wenn jemand anderes ein Konto ändert (nur mit eingerichtetem Mailserver).
- Beantwortete Umfragefragen behalten ihren Wortlaut, und die Auskunft nennt ihn zu jeder Antwort.
- Hinweis an die Person, wenn jemand anderes ihr Konto ändert. Auskunft mit Änderungsverlauf, Löschlauf mit Nachweis je Zeile.
- Täglicher Löschlauf nach Frist, Export der eigenen Daten, Ausfallgrund nur als Kategorie. Die Befunde der Prüfung vom 24.12.2026
  stehen im [Register der Auflagen](docs/DATENSCHUTZ-AUFLAGEN.md).
