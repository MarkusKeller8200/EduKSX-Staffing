# Datenschutz-Folgenabschätzung – Modul `staffing`

**Entwurf.** Nach der [Modulvorlage](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-MODULVORLAGE.md) 4.3.
Im Kanton Zürich gilt zusätzlich die Vorlage des Kantons; bei besonderen Risiken folgt die Vorabkontrolle durch die Datenschutzstelle.
Arbeitshilfe, keine Rechtsberatung.

Stand: 2026-12-24 · Modulversion: 0.1.0 (in Entwicklung) · Geprüft durch Fachperson: offen

## 1. Vorhaben

Das Modul plant Stellen, Einsätze und Pensen einer Schule und führt Gespräche und Personaldossier. Es richtet sich an Schulleitung und
Schulverwaltung; Mitarbeitende sehen eigene, freigegebene Angaben. Zwecke, Daten und Empfänger stehen im
[Verzeichnis](DATENSCHUTZ-VERZEICHNIS.md).

## 2. Notwendigkeit und Verhältnismässigkeit

| Frage | Antwort | Status |
|---|---|---|
| Ist jede Angabe nötig? | Geburtsdatum nur für die Altersentlastung, Ausfallgrund nur als Kategorie, Klassen ohne Namen von Schülerinnen und Schülern, Dokumente nur als Verweis | Im Test |
| Gibt es eine mildere Lösung? | Schulen, die das Dossier anderswo führen, lassen den Bereich leer; abschalten lässt er sich noch nicht (SF7) | Offen |
| Wie lange und warum? | Fristen im Verzeichnis, mit Archivgesetz und Personalrecht zu prüfen | Offen |
| Daten Minderjähriger? | nein, nur Zahlen je Klasse | Im Test |

## 3. Risiken für die Betroffenen

Wahrscheinlichkeit und Schwere sind ein Vorschlag und von der Schule zu bestätigen.

| Risiko | Wahrscheinlichkeit | Schwere | Massnahmen | Status |
|---|---|---|---|---|
| Eine andere Schule sieht Gespräche oder Dossier | tief | hoch | Schule am Eintrag, Tests in `DossierPrivacyTest` | Im Test |
| Zugriff mit gestohlenem Konto | mittel | hoch | zweiter Faktor, Sperre nach Fehlversuchen, Protokoll, Passkeys, Hinweis bei Änderungen am Konto; Passkey-Pflicht fehlt | In Arbeit (#6) |
| Unbefugte Einsicht durch Berechtigte | mittel | hoch | Protokoll jeder Einsicht; die Schule muss es kontrollieren | Offen |
| Abfluss über Exporte oder Protokolle | tief | mittel | Export ohne Geburtsdaten und Bemerkungen, Werte in Fehlermeldungen maskiert | Im Test |
| Verlust oder Verfälschung | mittel | mittel | Änderungsverlauf, Konflikterkennung; Wiederherstellung noch nicht getestet | Offen |
| Falsche Entscheide wegen ungeprüfter kantonaler Werte | mittel | mittel | Hinweis «ungeprüft» auf jeder Planungsseite | In Arbeit (#3) |

## 4. Ergebnis

| Punkt | Status |
|---|---|
| Restrisiko beurteilen | Offen |
| Vorabkontrolle klären | Offen (#5) |
| Freigabe durch die Schule | Offen |

## 5. Verlauf

- 2026-12-24: Entwurf aus der Umsetzung und der Prüfung P1.
