# Register der Datenschutz-Auflagen – EduKSX-Staffing

Hier stehen die Auflagen aus den Datenschutzprüfungen (anwendbares Recht: IDG (Kanton Zürich)). Das Register gilt ab
Personendaten. Berührt eine Arbeit Personendaten, Anmeldung, Rechte, Protokolle, Exporte, Schnittstellen oder externe Dienste, prüft sie der
Subagent `privacy-reviewer`: zuerst den Plan, dann die Umsetzung. Eine solche Arbeit gilt erst als fertig, wenn ihre
Auflagen hier erfüllt sind. Das Register ist keine Rechtsauskunft und keine Aussage, dass das Projekt
datenschutzkonform ist. Es enthält keine Personendaten.

**Status je Auflage:** Offen, In Arbeit, Im Test, 🟢 Erledigt. Eine Auflage setzt erst die Nachprüfung bzw.
Projektverantwortliche:r auf «Erledigt». Offene Auflagen werden nachgeführt, nie stillschweigend gestrichen.

**Beta-Regel (ab «besonders schützenswert»):** Ein Pull Request darf als Beta gemergt werden, wenn nur Auflagen der Schwere «vor dem Echtbetrieb» offen sind; blockierende Auflagen sind vorher erfüllt. Vor dem Echtbetrieb werden alle Einwände, besonders die des Datenschutzes, in einer abschliessenden Prüfung erneut aufgenommen.

## Prüfungen

Geprüft hat jeweils der `privacy-reviewer` in eigenem Kontext, nicht die Stelle, die geplant oder umgesetzt hat.

| Prüfung | Datum | Gegenstand (Plan, Issue, PR) | Urteil | Auflagen |
| ------- | ----- | ---------------------------- | ------ | -------- |
| P1 | 2026-12-24 | Umsetzung des Konzepts (vor dem ersten Pull Request) | nicht freigeben, 4 blockierende Befunde; danach behoben | 1–17 |
| P2 | 2026-12-24 | Nachprüfung der Behebung (Pull Request #11) | unbedenklich mit Auflagen; 1, 2 und 4 erfüllt, 3 teilweise, danach ergänzt | 18–21 |
| P3 | 2026-12-24 | Passkeys, Hinweis am Konto, Auskunft, Löschnachweis, Listen, Glossar | unbedenklich mit Auflagen; keine blockierend | 22–26 |
| P4 | 2026-12-28 | Eigene Fragen, Vorschläge, Fristen an EduKSX-Planner (#23) | unbedenklich mit Auflagen; keine blockierend | 27–28 |
| P5 | 2026-12-28 | E-Mail bei Änderungen am Konto, Mehrferien, Behebung von P4 | unbedenklich mit Auflagen; keine blockierend | 29–31 |

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Hosting und Verträge, Rechtsgrundlage und Fristen im Personalrecht, Vorabkontrolle, das Innere von `eduksx/core`,
die Behebung der Befunde aus P2 und P3, das Script des Glossary. Die Prüfung las den Code, sie stellte die Fälle nicht nach.

## Auflagen

| Nr. | Prüfung | Schwere | Kurztext | Fundstelle bzw. Umsetzung | Status |
| --- | ------- | ------- | -------- | ------------------------- | ------ |
| 1 | P1 | blockierend | Schulleitung erschliesst fremde Dossiers, indem sie eine Person einer anderen Schule in die eigene Planung aufnimmt | `school_id` an Gespräch und Eintrag, `app/Support/SchoolAccess.php`, Tests in `DossierPrivacyTest` | Im Test |
| 2 | P1 | blockierend | Arbeitet eine Person an zwei Schulen, sehen beide Schulleitungen alles | wie 1 | Im Test |
| 3 | P1 | blockierend | Schulverwaltung schaltet sich über die Kategorie das Dossier frei oder löscht es mit einer kurzen Frist | «Betrifft die Anstellung» ist mit Einträgen fest, Frist mindestens 5 Jahre und mit Einträgen nur verlängerbar, nur noch `dossier.employment`; Umkategorisieren prüft den alten Stand | Im Test |
| 4 | P1 | blockierend | Einsicht über Änderung, Wiederherstellung, Papierkorb und Gesprächsliste ohne Protokoll | `DossierLog` in allen Antworten, Papierkorb nennt nur die Person | Im Test |
| 5 | P1 | vor dem Echtbetrieb | Schulleitung liest und ändert das eigene Dossier | eigene Person ausgeschlossen | Im Test |
| 6 | P1 | vor dem Echtbetrieb | Texte des Dossiers in Fehlerprotokollen der Datenbank | `mask_bindings_in_exception_messages` in `config/database.php` | Im Test |
| 7 | P1 | vor dem Echtbetrieb | Personen und gesperrte Konten werden nie gelöscht | `staffing:loeschfristen` | Im Test |
| 8 | P1 | vor dem Echtbetrieb | Zurückgehaltene Zeilen im Papierkorb fallen nicht auf | frühere Freigaben gehen mit, Ausgabe und Protokoll nennen «Zurückgestellt» | Im Test |
| 9 | P1 | vor dem Echtbetrieb | Auskunft unvollständig | frühere Freigaben, Mutationen, Stellvertretungen, Schulen, Papierkorb und Änderungsverlauf in `OwnData`; Verlauf nennt Zeitpunkt, Felder und ob es die Person selbst war, auch zu entzogenen Schulen. Zuteilungen des Entwurfs fehlen bewusst, sie stehen in der Freigabe | Im Test |
| 10 | P1 | vor dem Echtbetrieb | Begründung einer Mutation kann Gesundheitsangaben enthalten | als personenbezogen klassiert, Hinweis am Feld | Im Test |
| 11 | P1 | vor dem Echtbetrieb | Datenschutzunterlagen nicht für dieses Modul ausgefüllt | `docs/DATENSCHUTZ*.md`, `docs/NACHWEIS-ISMS.md`; Angaben der Schule fehlen | In Arbeit |
| 12 | P1 | Hinweis | Administration kann Konto und zweiten Faktor einer Schulleitung übernehmen; protokolliert, ohne Meldung | `AccountNotices`: Hinweis auf der Übersicht und unter «Konto», 90 Tage, nicht wegklickbar; Änderung der E-Mail wird neu protokolliert. Zweiter Weg seit 28.12.2026: `AccountChanged`, E-Mail ohne Einzelheiten und ohne Link an die bisherige Adresse, sobald ein Mailserver eingerichtet ist | Im Test |
| 13 | P1 | Hinweis | Eingereichte Umfragen lassen sich löschen | gesperrt; Ändern bleibt mit Verlauf (ST-H4). Mit einer gelöschten Person geht die Umfrage nach der Frist des Papierkorbs mit | Im Test |
| 14 | P1 | Hinweis | Gespräch einer anderen Person am Eintrag möglich | geprüft in `RecordWriter` | Im Test |
| 15 | P1 | Hinweis | Datenschutzseite nennt Geburtsjahr statt Geburtsdatum | berichtigt | Im Test |
| 16 | P1 | Hinweis | Schlüssel und Datenbanken könnten ins Image gelangen | `.dockerignore` | Im Test |
| 17 | P1 | Hinweis | Der Löschlauf hinterlässt keinen Nachweis je gelöschter Zeile | `PruneExpired::purge`: je Zeile ein Eintrag «gelöscht» im Änderungsverlauf mit Tabelle und Kennung, ohne Inhalt. Unterlisten und das Protokoll der Planung gehen mit ihrer Planung bzw. Zeile, ohne eigenen Eintrag | Im Test |
| 18 | P2 | vor dem Echtbetrieb | Über die API liess sich die Person eines Planungseintrags austauschen, deren Umfrage und Ausfälle gingen an die neue | `user_id` nach dem Anlegen fest | Im Test |
| 19 | P2 | vor dem Echtbetrieb | Löschlauf entfernte frühere Freigaben von Personen, die er danach behielt | beides in derselben Transaktion | Im Test |
| 20 | P2 | vor dem Echtbetrieb | Schulverwaltung konnte Dossiereinträge an eine andere Schule verschieben | `school_id` fest, beim Anlegen nur Schulen, an denen die Person geplant ist | Im Test |
| 21 | P2 | Hinweis | Löschlauf löst Verweise auf gelöschte Gespräche ohne Eintrag im Änderungsverlauf | gelöster Verweis steht als Änderung am Eintrag im Verlauf | Im Test |
| 22 | P3 | vor dem Echtbetrieb | Script des Glossary blieb beim Wechsel auf Seiten der Anmeldung aktiv | `ReloadForLogin` lädt diese Seiten ganz neu | Im Test |
| 23 | P3 | vor dem Echtbetrieb | Unterlagen nannten das Glossary nicht als Empfänger | `DATENSCHUTZ.md`, `DATENSCHUTZ-VERZEICHNIS.md`, Datenschutzseite | Im Test |
| 24 | P3 | Hinweis | Passkeys überlebten das Zurücksetzen des Passworts über den Link | der Link entfernt sie | Im Test |
| 25 | P3 | Hinweis | Auskunft nannte Feldnamen zu Gesprächen vor der Freigabe | ohne Feldnamen | Im Test |
| 26 | P3 | Hinweis | Ereignisse zu Passkeys stehen ohne Organisation im Sicherheitsprotokoll | im EduKSX-Core zu lösen | Offen |
| 27 | P4 | vor dem Echtbetrieb | Wortlaut einer beantworteten Umfragefrage liess sich ändern, die Antwort stand dann unter einer anderen Frage | `RecordWriter::guard`: fest, sobald es Antworten gibt | Im Test |
| 28 | P4 | vor dem Echtbetrieb | Auskunft nannte zu Antworten nur die Kennung der Frage | `OwnData::export` nennt den Wortlaut | Im Test |
| 29 | P5 | vor dem Echtbetrieb | Antwort des Mailservers mit der Adresse bliebe in `failed_jobs` | `AccountChanged::send` speichert nur die Art des Fehlers | Im Test |
| 30 | P5 | vor dem Echtbetrieb | Neuer Einrichtungslink vom Server aus für ein bestehendes Konto ohne Protokoll und Meldung | `CreateAdmin` protokolliert und meldet | Im Test |
| 31 | P5 | Hinweis | Schulleitung kann Antworten an der Umfrage entfernen, die Frage umformulieren und Antworten neu eintragen | jeder Schritt steht im Änderungsverlauf; bewusst nicht gesperrt (ST-H4) | Im Test |

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
