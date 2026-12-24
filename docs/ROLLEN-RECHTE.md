# Rollen und Rechte – staffing

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | `care_lead` | `principal` | `school_office` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `absences.read` | Ausfälle und Stellvertretungen lesen | `staffing:absences.read` | normal, besonders schützenswert |  |  |  |  | ✓ | ✓ | – |
| `absences.write` | Ausfälle, Stellvertretungen und Rapporte erfassen | `staffing:absences.write` | normal |  |  |  |  | ✓ | ✓ | ✓ |
| `accounts.manage` | Konten anlegen, sperren, Rollen und Schulen zuweisen | `staffing:accounts.admin` | privileged |  |  | ✓ |  |  |  | ✓ |
| `care.read_school` | Tagesstrukturen lesen | `staffing:care.read` | normal |  | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `care.write` | Angebote der Tagesstrukturen pflegen und freigeben | `staffing:care.write` | normal |  |  |  | ✓ |  |  | ✓ |
| `changes.write` | Mutationen im Schuljahr erfassen und entscheiden | `staffing:changes.write` | normal |  |  |  |  | ✓ | ✓ | ✓ |
| `dossier.employment` | Dossiereinträge zur Anstellung führen und Freigegebenes lesen | `staffing:dossier.write` | normal, besonders schützenswert |  |  |  |  |  | ✓ | – |
| `dossier.read` | Gespräche und Personaldossier der eigenen Schule lesen | `staffing:dossier.read` | normal, besonders schützenswert |  |  |  |  | ✓ |  | – |
| `dossier.write` | Gespräche und Personaldossier der eigenen Schule führen | `staffing:dossier.write` | privileged |  |  |  |  | ✓ |  | ✓ |
| `own.read` | Eigenes Pensum, eigene Umfrage und freigegebene Gespräche lesen | `staffing:own.read` | normal | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `own.write` | Eigene Pensenumfrage ausfüllen und einreichen | `staffing:own.write` | normal | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `parameters.write` | Vorgaben, Lektionentafeln, Schuljahre und Stellenplan pflegen | `staffing:parameters.write` | normal |  | ✓ | ✓ |  |  | ✓ | ✓ |
| `planning.read_school` | Stellenplan, Klassen, Einsätze, Personen, Ressourcen und Freigaben lesen und exportieren | `staffing:planning.read` | normal |  | ✓ | ✓ |  | ✓ | ✓ | ✓ |
| `planning.write` | Klassen, Einsätze, Personen, Berufsauftrag und Ressourcen planen | `staffing:planning.write` | normal |  |  |  |  | ✓ |  | ✓ |
| `releases.employ` | Freigegebene Pensen anstellen, Änderungen quittieren und Budget sperren | `staffing:releases.write` | normal |  |  |  |  |  | ✓ | ✓ |
| `releases.write` | Pensen freigeben und Freigaben zurückziehen | `staffing:releases.write` | normal |  |  |  |  | ✓ |  | ✓ |
| `schools.read_all` | Alle Schulen der Schulgemeinde sehen | `staffing:schools.read` | normal |  | ✓ | ✓ |  |  | ✓ | ✓ |
| `surveys.manage` | Pensenumfrage durchführen und in die Planung übernehmen | `staffing:surveys.write` | normal |  |  |  |  | ✓ |  | ✓ |
| `system.read` | Betriebsstand lesen | `staffing:system.admin` | privileged |  |  | ✓ |  |  |  | ✓ |
| `system.write` | Angaben der Betreiberin pflegen | `staffing:system.admin` | privileged |  |  | ✓ |  |  |  | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
