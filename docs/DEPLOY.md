# Betrieb – EduKSX-Staffing

## 1. Auf dem eigenen Rechner

Braucht Git und Docker (unter Windows Docker Desktop, gestartet).

| System | Aufruf |
| --- | --- |
| Windows | `scripts\deploy-lokal.cmd` doppelklicken |
| Linux, macOS, Git Bash | `bash scripts/deploy-lokal.sh` |

Das Skript arbeitet in einer eigenen Kopie (`%LOCALAPPDATA%\eduksx-staffing-docker` bzw. `~/.cache/eduksx-staffing-docker`). Ein
vorhandener Arbeitsordner bleibt unberührt. Schritte: `main` holen, Zweig zusammenführen, Image bauen, Container `eduksx-staffing`
ersetzen, auf die Bereitschaft warten. Startet der neue Container nicht, läuft danach wieder der vorherige.

| Option | Wirkung |
| --- | --- |
| `--nur-main` | nur `main`, ohne Zweig |
| `--zweig <name>` | anderer Zweig |
| `--push` | den Merge auch auf GitHub nach `main` übertragen; ohne diese Option ändert sich dort nichts |
| `--leer` | ohne erfundene Personen, mit eigener Datenbank |
| `--demo` | zurück zur Demo |
| `--port <nummer>` | anderer Port als 8190 |

Die Daten liegen in den Volumes `eduksx-staffing-demo` und `eduksx-staffing-daten` und bleiben bei jedem Aufruf erhalten.

### Zugänge der Demo

Alle Personen sind erfunden. Das Passwort ist überall `Muster-Einsatzplan-2027`.

| E-Mail | Rolle | Zweiter Faktor |
| --- | --- | --- |
| `petra.leitwerk@schule.example` | Schulleitung | ja |
| `sven.verwaltung@schule.example` | Schulverwaltung | ja |
| `marco.hort@schule.example` | Leitung Tagesstrukturen | ja |
| `lea.muster@schule.example` | Mitarbeitende | nein |
| `ada.admin@schule.example` | Administration | ja |

Den Code für den zweiten Faktor zeigt [`scripts/einmalpasswort-demo.html`](../scripts/einmalpasswort-demo.html): herunterladen und im
Browser öffnen, sie braucht kein Netz. Oder das Geheimnis `JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP` in einer Authenticator-App eintragen. Es gilt nur für die
Demo. Die Demo lässt sich mit `APP_ENV=production` nicht laden.

## 2. Auf einem Server

[`docker/compose.yaml`](../docker/compose.yaml) startet EduKSX-Staffing mit PostgreSQL 18. Davor gehört ein Reverse Proxy mit HTTPS,
der `X-Forwarded-Proto` und `Host` weitergibt.

```bash
cd docker
mkdir -p secrets && openssl rand -hex 32 > secrets/db_password && chmod 644 secrets/db_password && chmod 700 secrets
cat > .env <<'ENDE'
APP_URL=https://staffing.schule.example
STAFFING_ORGANIZATION_NAME=Name der Schule
ENDE
docker compose up -d --build
docker compose exec app php artisan staffing:admin-anlegen
```

Der letzte Befehl gibt einen Link aus, unter dem die Administration ihr Passwort setzt. Weitere Konten entstehen in der
Anwendung unter «Konten». `docker/.env` und `docker/secrets/` sind von Git und vom Image ausgeschlossen.

Fristen erscheinen als Termine in EduKSX-Planner, wenn `PLANNER_URL` und `PLANNER_TOKEN` gesetzt sind. Das Token gehört zu einem
Servicekonto in EduKSX-Planner mit dem Recht «Fristen eines anderen Moduls melden» (`planner:deadlines.write`). Gemeldet wird bei jeder
Änderung und einmal täglich, von Hand mit `php artisan staffing:fristen-melden`.

Ändert jemand anderes ein Konto, erhält die Person eine kurze E-Mail ohne Einzelheiten. Dafür in `docker/.env` `MAIL_MAILER=smtp`,
`MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` und `MAIL_FROM_ADDRESS` (leer = Benutzername) setzen. Vorgabe ist Port 465 mit TLS (`MAIL_SCHEME=smtps`). Ohne
Mailserver bleibt es beim Hinweis in der Anwendung. Den Mailserver betreibt die Schule oder ein Anbieter mit Vertrag, in der Schweiz.

Passkeys gelten für den Host von `APP_URL`. Ändert er sich, richten alle ihre Passkeys neu ein; Passwort und Code gelten weiter.

### Fertiges Image

Jeder Stand von `main` und jede Version liegt als signiertes Image unter `ghcr.io/markuskeller8200/eduksx-staffing-app` (Workflow
`container`). Tag `main` ist für die Testumgebung mit erfundenen Daten. In der Produktion das Image einer freigegebenen Version
mit Digest festhalten und vor dem Ausrollen die Herkunft prüfen:

```bash
gh attestation verify oci://ghcr.io/markuskeller8200/eduksx-staffing-app@sha256:… --repo MarkusKeller8200/EduKSX-Staffing
```

In `docker/.env` setzt `STAFFING_IMAGE` das Image; dann ohne `--build` starten. Der Container läuft als `www-data`, nicht als root.
Er führt Warteschlange und Zeitplan selbst aus, eigene Container dafür braucht es nicht. Bestehende Volumes laufen weiter. Dateien
für Geheimnisse müssen für `www-data` lesbar sein, darum schützt der Ordner `secrets` sie auf dem Server.

**Aktualisieren:** neuen Stand holen, sichern, `docker compose up -d --build`. Die Migrationen laufen beim Start.

### Sicherung

| Was | Wie |
| --- | --- |
| Datenbank | `docker compose exec -T postgres pg_dump -U staffing -Fc staffing > staffing.dump` |
| Schlüssel und Dateien | Volume `daten`, darin `storage/app/.app_key` |

Ohne den Schlüssel sind die Geheimnisse der zweiten Faktoren nicht lesbar. Beides getrennt, verschlüsselt und in der Schweiz
aufbewahren. Mit SQLite (lokal) legt der Container vor jedem Start eine Kopie unter `storage/app/backups` an; es bleiben zehn, und
nach 30 Tagen löscht sie der tägliche Löschlauf.

### Regelmässige Aufgaben

Der Container führt sie selbst aus. `staffing:loeschfristen` löscht täglich, was die Frist überschritten hat; der letzte Lauf steht
unter «System».

## 3. Störungen

| Zeichen | Abhilfe |
| --- | --- |
| «Port belegt» | `--port 8191` anhängen |
| «Konflikt» beim Zusammenführen | nichts wurde verändert; Zweig auf GitHub mit `main` abgleichen oder `--nur-main` |
| Container startet nicht | `docker logs eduksx-staffing` |
| Handy mit zweitem Faktor verloren | `docker exec -it eduksx-staffing php artisan staffing:zweiten-faktor-zuruecksetzen` |
