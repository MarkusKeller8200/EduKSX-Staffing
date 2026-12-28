# EduKSX-Staffing

Einsatzplanung für Schulen im Kanton Zürich. Teil der EduKSX-Plattform, Modulschlüssel `staffing`.

Vom Stellenplan bis zur Anstellung: Vollzeiteinheiten berechnen, Klassen und Einsätze planen, Personen zuteilen, Pensum und
Berufsauftrag prüfen, freigeben und anstellen. Dazu Pensenumfrage, Stellvertretungen, Tagesstrukturen, Gespräche und
Personaldossier. Das VZE-Tool des Volksschulamts wird im Original ausgefüllt.

**Stand:** Version 0.1.0 zum Testen. Das Konzept ist umgesetzt, siehe [Projektstand](docs/PROJEKTSTAND.md). Noch nicht für den Echtbetrieb
freigegeben: Die kantonalen Werte sind nicht mit den Originalen abgeglichen, und die Prüfpunkte in Kapitel 7 des
[Konzepts](docs/KONZEPT-STAFFING.md) sind offen.

## Ausprobieren

Braucht nur Git und Docker.

```bash
bash scripts/deploy-lokal.sh
```

Unter Windows genügt ein Doppelklick auf `scripts\deploy-lokal.cmd`. Das Skript baut das Image und ersetzt den Container
`eduksx-staffing`. Danach läuft die Anwendung mit erfundenen Personen unter <http://localhost:8190>. Zugänge, Optionen und der
Betrieb auf einem Server stehen in [docs/DEPLOY.md](docs/DEPLOY.md).

## Entwickeln

PHP 8.6, Composer, Node 26. Grundlage sind Laravel 13, Inertia mit React und TypeScript, `eduksx/core` und `@eduksx/ui`.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch storage/app/database/staffing.sqlite && php artisan migrate
STAFFING_DEMO=true php artisan staffing:demo
composer dev
```

Prüfen: `composer ci:check` und `npm test`.

## Dokumente

| Dokument | Inhalt |
| --- | --- |
| [Konzept](docs/KONZEPT-STAFFING.md) | Anforderungen, Entscheide, Prüfpunkte |
| [Fachregeln](docs/ANFORDERUNGEN-STAFFING.md) | Werte und Formeln des Kantons Zürich |
| [Projektstand](docs/PROJEKTSTAND.md) | was umgesetzt ist, Aufbau des Codes |
| [Betrieb](docs/DEPLOY.md) | lokal und auf dem Server, Sicherung |
| [Datenschutz](docs/DATENSCHUTZ.md) | Datenfluss, Fristen, Zugriff |
| [Rollen und Rechte](docs/ROLLEN-RECHTE.md) | aus dem Code erzeugt |
| [Lizenzen](docs/LIZENZEN.md) | verwendete Komponenten |
| [API](openapi/staffing-v1.json) | OpenAPI 3.1, in der Anwendung unter `/api/docs` |

Termine, Ferien und Fristen führt [EduKSX-Planner](https://github.com/MarkusKeller8200/EduKSX-Planner). Plattformweite Vorgaben
stehen in [EduKSX-Architektur](https://github.com/MarkusKeller8200/EduKSX-Architektur). Den klickbaren Prototyp gibt es in
[EduKSX-Prototyp](https://markuskeller8200.github.io/EduKSX-Prototyp/einsatzplanung/).

Lizenz: AGPL-3.0-or-later, siehe [LICENSE](LICENSE).
