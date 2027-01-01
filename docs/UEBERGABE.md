# Übergabe an einen neuen Chat – EduKSX-Staffing

Stand: **2026-12-28** – Modul nach dem Konzept umgesetzt, Version 0.1.0 zum Testen.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → [KONZEPT-STAFFING.md](KONZEPT-STAFFING.md) Kapitel 6.

**Stand Code und CI**

- `main` enthält das ganze Modul (#11).
- Blueprint 0.17.0 ist angewendet (28.12.2026), samt Labels und Meilensteinen (Admin-Issue #17).
- Aus dem Konzept ergänzt (24.12.2026): Passkeys (#6), Auflagen 9, 12, 17, 21 (#5), Listen und Glossar (#10). Im Test.
- Danach ergänzt (24.12.2026, im Test): npm-Updates (#19), ST-Z10, ST-H5, ST-J6 (#10), VZE-Tool für Kindergarten und
  Primarstufe samt Übernahme (#9), Fristen an EduKSX-Planner und Soll-Arbeitszeit in der API (#7).
- Offen ist, was Originale oder Entscheide braucht: kantonale Werte (#3), DSFA (#5), weitere Blätter des VZE-Tools (#9),
  ST-H6, ST-K6 (#10).
- PHP 8.6 seit 28.12.2026 (#19), früher als KONZEPT-STACK mit 8.5. `mbstring` baut das `Dockerfile` selbst, weil es dem Image ab
  PHP 8.6 fehlt.
- Wartet auf andere: Row-Level-Security (#8) auf Prototyp und Entscheid DB-E5 in EduKSX-Architektur, Passkey-Pflicht auf
  EduKSX-Core. OIDC folgt nach dem Pilot und braucht die App-Registrierung im Mandanten der Schule.
- `@eduksx/ui` 0.18.0 übernommen (28.12.2026). Alle vier Stile sind wählbar, Space Grotesk für Titel liegt in
  `resources/fonts`.
- Alle Einstellungen des Blueprints sind gesetzt, auch jene von Hand (24.12.2026): Themen, Schutz von `main` und
  Versions-Tags, Umgebungen, Merge-Regeln und Sicherheitsmeldungen. Die Variablen `APP_URL` und `DEPLOY_*` sind noch leer.
- Entscheid 2026-12-24 (Kachel): öffentliche Projektseite (GitHub Pages, Ordner `site/`) ist eingeschaltet.
- Version 0.1.0 ist das erste Release (28.12.2026), zum Testen mit erfundenen Daten. Laufend ist jetzt der Meilenstein 0.2.0.
- Hosting des Pilots: Infomaniak, bestehender Server (Entscheid 2026-12-28, #32). Zuerst Test mit erfundenen Daten. Das Image baut
  und signiert der Workflow `container`; Stack, Sicherung und Überwachung liegen im Repository für den Betrieb.
- Prüfen: `composer ci:check` und `npm test`, je etwa eine Minute.
- Neue Versionen von `eduksx/core` schlägt Dependabot als eigenen Pull Request ohne Wartezeit vor (#39). Vor dem Merge Brüche und
  Migrationen in den Versionshinweisen prüfen. Status: Im Test.
- `eduksx/core` 0.19.0 ist übernommen, samt den Migrationen des Core. Status: Im Test.

**Offene Issues und ihr Status**

Siehe [PROJEKTSTAND.md](PROJEKTSTAND.md) › «Offen bzw. geplant». Alle gehören zu 0.2.0. #3, #5, #6, #8 und #22 stehen
auf `triage` (erst nach Freigabe; #5 und #6 sind teilweise umgesetzt), #7, #9, #10 und #32 auf `_2 in Arbeit`.
#19 ist mit 0.1.0 erledigt, die npm-Updates in PR #29 sind noch offen.

**Abgelegte Dateien aus Chats:** keine

**Hinweise für die Arbeit**

- Demo mit erfundenen Personen: `bash scripts/deploy-lokal.sh`, Zugänge in [DEPLOY.md](DEPLOY.md). Ein Einmalcode gilt nur einmal,
  Skripte melden sich darum je Konto einmal an.
- Kein VZE-Tool und keine andere Vorlage einchecken. Die Tests bauen eine eigene Arbeitsmappe (`tests/js/workbook.ts`).
- Fristen an EduKSX-Planner laufen über die Warteschlange; der Zeitplaner arbeitet sie jede Minute ab, wenn `PLANNER_URL` und
  `PLANNER_TOKEN` gesetzt sind.
- `public/hilfe` darf nicht entstehen, der Ordner verdeckt die Seite `/hilfe`. Bilder liegen in `public/bilder/hilfe`.
- Jede neue Seite gehört in die Sitemap, sonst schlägt `SitemapTest` fehl.
- Nach Änderungen an `Definitions.php` `php artisan staffing:openapi` ausführen, nach Änderungen an Rechten
  `php artisan eduksx:rollen-rechte`.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-28 – Version 0.1.0

- #25 (UI 0.18.0) im Auftrag von Projektverantwortliche:r abgehakt und geschlossen, #12 der Version 0.1.0 zugeordnet.
- #3, #5, #19 und PR #29 in den Meilenstein 0.2.0 verschoben. Offene Issues ohne Version gibt es keine.
- Offen: #3, #5 bis #10, #19, #22.

### Sitzung 2026-12-24 – Modul aufgebaut

- Blueprint angewendet, Konzept umgesetzt, Docker und Skript fürs lokale Deployment.
- Unabhängige Datenschutzprüfung: 17 Befunde, davon 4 blockierend und behoben; Nachprüfung mit 4 weiteren, 3 behoben (#5).
- Offen: #3, #5 bis #10, #19 (Dependabot #13 und #15 schlagen fehl).

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-28 (Auftrag im Chat und Kachel): Version 0.1.0 von EduKSX-Staffing veröffentlichen, offene Issues nach 0.2.0.
- Entscheid 2026-12-28 (Kacheln): Mehrferien als Ressource je Schule einschaltbar, ab Werk aus. Kantonale Werte zentral pflegen,
  Freigabe durch Projektverantwortliche:r. Hosting des Pilots bei Infomaniak. OIDC erst nach dem Pilot. Kurze
  E-Mail ohne Einzelheiten, wenn jemand anderes ein Konto ändert. Glossary in Produktion vorerst aus. PHP 8.6.
- Entscheid 2026-12-24 (Auftrag im Chat): Konzept als Modul umsetzen, inkl. Docker `eduksx-staffing`.
- Entscheid 2026-12-24 (Kachel): SF7 bis SF9 wie umgesetzt, siehe Konzept (#4).
