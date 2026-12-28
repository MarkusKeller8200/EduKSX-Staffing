import InfoLayout, { InfoSection } from '@/layouts/info-layout';

/** Bildschirmfotos aus der Demo mit erfundenen Personen: node scripts/hilfe-bilder.mjs */
function Shot({ name, alt }: { name: string; alt: string }) {
    return (
        <img
            src={`/bilder/hilfe/${name}.webp`}
            alt={alt}
            width={1200}
            height={750}
            loading="lazy"
            className="h-auto w-full rounded-lg border border-border"
        />
    );
}

const TOPICS = [
    ['umfrage', 'Pensenumfrage ausfüllen'],
    ['pensum', 'Mein Pensum'],
    ['passkey', 'Mit Passkey anmelden'],
    ['planen', 'Schuljahr planen'],
    ['freigeben', 'Pensen freigeben'],
    ['vze', 'VZE-Tool'],
    ['jahr', 'Während des Schuljahrs'],
    ['dossier', 'Gespräche und Dossier'],
    ['verwaltung', 'Schulverwaltung'],
    ['tagesstrukturen', 'Tagesstrukturen'],
    ['administration', 'Administration'],
    ['begriffe', 'Begriffe'],
    ['probleme', 'Wenn etwas nicht klappt'],
] as const;

/** Hilfe in Einfacher Sprache, nach Aufgabe gegliedert (W5). */
export default function Help() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="So arbeiten Sie mit EduKSX-Staffing. Die Bilder zeigen erfundene Personen."
        >
            <nav aria-label="Inhalt dieser Seite">
                <ul className="flex flex-wrap gap-x-5 gap-y-2 underline underline-offset-4">
                    {TOPICS.map(([id, label]) => (
                        <li key={id}>
                            <a href={`#${id}`}>{label}</a>
                        </li>
                    ))}
                </ul>
            </nav>
            <InfoSection id="umfrage" title="Pensenumfrage ausfüllen">
                <ol>
                    <li>
                        Öffnen Sie{' '}
                        <a href="/meine/umfrage">Meine Pensenumfrage</a>.
                    </li>
                    <li>
                        Tragen Sie ein, wie viel und was Sie im nächsten
                        Schuljahr arbeiten möchten.
                    </li>
                    <li>
                        Noch nicht fertig? Tippen Sie auf «Zwischenspeichern».
                    </li>
                    <li>Fertig? Tippen Sie auf «Einreichen».</li>
                </ol>
                <p>
                    Es sind Wünsche. Die Schulleitung bespricht mit Ihnen, was
                    möglich ist.
                </p>
            </InfoSection>
            <InfoSection id="pensum" title="Mein Pensum">
                <p>
                    Unter <a href="/meine/pensum">Mein Pensum</a> steht, was die
                    Schulleitung für Sie freigegeben hat: Klassen, Fächer,
                    Aufgaben und Stellenprozente. Solange geplant wird, sehen
                    Sie noch nichts.
                </p>
            </InfoSection>
            <InfoSection id="passkey" title="Mit Passkey anmelden">
                <ol>
                    <li>
                        Öffnen Sie <a href="/konto">Konto</a> und richten Sie
                        zuerst den zweiten Faktor ein.
                    </li>
                    <li>
                        Geben Sie bei «Passkeys» dem Gerät einen Namen und
                        tippen Sie auf «Passkey einrichten».
                    </li>
                    <li>
                        Danach genügt beim Anmelden «Mit Passkey anmelden», mit
                        Fingerabdruck, Gesicht oder PIN.
                    </li>
                </ol>
                <p>
                    Richten Sie Passkeys nur auf dem eigenen Gerät ein. Geht es
                    verloren, entfernen Sie den Passkey unter «Konto» und melden
                    sich mit Passwort und Code an.
                </p>
            </InfoSection>
            <InfoSection id="planen" title="Schuljahr planen">
                <ol>
                    <li>Wählen Sie oben die Schule und das Schuljahr.</li>
                    <li>
                        <a href="/planung/stellenplan">Stellenplan</a>: Tragen
                        Sie Schülerzahl und Sozialindex ein. Das Programm
                        rechnet die Stellen aus.
                    </li>
                    <li>
                        <a href="/planung/klassen">Klassen</a>: Erfassen Sie
                        jede Klasse mit ihrer Lektionentafel. Die Lektionen
                        entstehen von selbst.
                    </li>
                    <li>
                        <a href="/planung/unterricht">
                            Unterricht und Einsätze
                        </a>
                        : Teilen Sie Lektionen und Aufgaben Personen zu.
                    </li>
                    <li>
                        <a href="/planung/listen">Listen zum Drucken</a>:
                        Pensenübersicht und Präsenzliste, auf Papier oder als
                        PDF.
                    </li>
                    <li>
                        <a href="/planung/personen">Personen und Pensen</a>:
                        Vergleichen Sie Wunsch, Vereinbarung und Planung.
                    </li>
                </ol>
                <p>
                    Die Prüfung zeigt, was noch nicht stimmt. «Fehler» müssen
                    Sie vor der Freigabe beheben. Bei «Hinweis» entscheiden Sie.
                    Der Link daneben öffnet den{' '}
                    <a href="/hilfe/gesetze">Gesetzestext</a>.
                </p>
                <Shot
                    name="stellenplan"
                    alt="Seite Stellenplan mit verfügbaren und verplanten Vollzeiteinheiten und der Prüfung"
                />
                <Shot
                    name="unterricht"
                    alt="Seite Unterricht und Einsätze mit Lektionen je Klasse und zugeteilten Personen"
                />
            </InfoSection>
            <InfoSection id="freigeben" title="Pensen freigeben">
                <ol>
                    <li>
                        Öffnen Sie <a href="/planung/freigaben">Freigaben</a>.
                    </li>
                    <li>
                        Geben Sie eine Person oder alle bereiten Personen frei.
                    </li>
                    <li>
                        Die Schulverwaltung stellt an und bestätigt das im
                        Programm.
                    </li>
                </ol>
                <p>
                    Ändern Sie danach die Planung, zeigt das Programm der
                    Schulverwaltung vorher und nachher nebeneinander.
                </p>
                <Shot
                    name="freigaben"
                    alt="Seite Freigaben mit dem Stand jeder Person und einer Änderung nach der Freigabe"
                />
            </InfoSection>
            <InfoSection id="vze" title="VZE-Tool">
                <ol>
                    <li>
                        Laden Sie die Excel-Vorlage des Volksschulamts auf Ihren
                        Computer.
                    </li>
                    <li>
                        Öffnen Sie <a href="/planung/vze-tool">VZE-Tool</a> und
                        wählen Sie die Datei.
                    </li>
                    <li>
                        Prüfen Sie die Liste der Werte und tippen Sie auf
                        «Ausfüllen und herunterladen».
                    </li>
                </ol>
                <p>
                    Die Datei bleibt auf Ihrem Computer. Formeln und Formate der
                    Vorlage bleiben, wie sie sind. Öffnen Sie die Datei danach
                    in Excel und kontrollieren Sie sie, bevor Sie sie
                    einreichen.
                </p>
                <p>
                    Ist die Datei schon ausgefüllt, übernehmen Sie auf derselben
                    Seite die Schülerzahlen in die Klassen der Planung.
                </p>
            </InfoSection>
            <InfoSection id="jahr" title="Während des Schuljahrs">
                <ul>
                    <li>
                        <a href="/ablaeufe/stellvertretungen">
                            Stellvertretungen
                        </a>
                        : Ausfall, Vertretung und gehaltene Lektionen.
                        «Vorschläge» zeigt, wer Fächer und freies Pensum hat.
                        Schreiben Sie nie eine Diagnose auf.
                    </li>
                    <li>
                        <a href="/ablaeufe/mutationen">Mutationen</a>:
                        zusätzliche Lektionen mit Begründung und Finanzierung.
                    </li>
                    <li>
                        <a href="/ablaeufe/jahresablauf">Jahresablauf</a>: was
                        bis wann zu tun ist. Ist EduKSX-Planner angebunden,
                        stehen die Fristen auch dort als Termine.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="dossier" title="Gespräche und Dossier">
                <p>
                    Im <a href="/personal/dossier">Personaldossier</a> stehen
                    Gespräche und Einträge zu einer Person. Dokumente bleiben in
                    der Ablage der Schule, hier steht nur der Verweis. Jede
                    Einsicht wird protokolliert. Mit «Für die Person
                    freigegeben» sieht die Person den Eintrag unter «Mein
                    Pensum».
                </p>
            </InfoSection>
            <InfoSection id="verwaltung" title="Schulverwaltung">
                <ul>
                    <li>
                        <a href="/planung/freigaben">Freigaben</a>: Pensen
                        anstellen und Änderungen bestätigen.
                    </li>
                    <li>
                        <a href="/einstellungen/vorgaben">Kantonale Vorgaben</a>
                        : Werte je Schuljahr prüfen und nachführen.
                    </li>
                    <li>
                        <a href="/einstellungen/schuljahre">
                            Schulen und Schuljahre
                        </a>
                        : neues Schuljahr anlegen und die Planung übernehmen.
                    </li>
                    <li>
                        Führt eine Schule Mehrferien als Ressource, schalten Sie
                        das unter{' '}
                        <a href="/einstellungen/schuljahre">Schuljahre</a> bei
                        der Schule ein. Unter «Ressourcen» steht dann, wie viele
                        Stellenprozente der höhere Ferienanspruch braucht. Unter
                        «Freigegeben» zählt er bei Pensen, die danach
                        freigegeben werden.
                    </li>
                </ul>
                <Shot
                    name="vorgaben"
                    alt="Seite Kantonale Vorgaben mit Werten je Schuljahr und dem Vermerk geprüft oder ungeprüft"
                />
            </InfoSection>
            <InfoSection id="tagesstrukturen" title="Tagesstrukturen">
                <p>
                    Erfassen Sie unter{' '}
                    <a href="/ablaeufe/tagesstrukturen">Tagesstrukturen</a>{' '}
                    jedes Angebot mit Tag, Zeit und Kinderzahl. Das Programm
                    rechnet aus, wie viele Personen und Stellenprozente es
                    braucht.
                </p>
            </InfoSection>
            <InfoSection id="administration" title="Administration">
                <p>
                    Unter <a href="/admin/benutzer">Konten</a> legen Sie Konten
                    an, weisen Schulen zu und senden der Person den Link zum
                    Passwort. Unter <a href="/admin/system">System</a> tragen
                    Sie das Impressum ein.
                </p>
            </InfoSection>
            <InfoSection id="begriffe" title="Begriffe">
                <ul>
                    <li>
                        <strong>VZE</strong>: Vollzeiteinheit. Eine ganze Stelle
                        ist 1 VZE.
                    </li>
                    <li>
                        <strong>WL</strong>: Wochenlektion. Eine Lektion, die
                        das ganze Schuljahr jede Woche stattfindet.
                    </li>
                    <li>
                        <strong>Gestaltungspool</strong>: Stellen, welche die
                        Schule frei einsetzt.
                    </li>
                    <li>
                        <strong>Berufsauftrag</strong>: alle Aufgaben einer
                        Lehrperson in Stunden pro Jahr.
                    </li>
                    <li>
                        <strong>SSG</strong>: Schulergänzende Gemeindestellen,
                        bezahlt von der Gemeinde.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="probleme" title="Wenn etwas nicht klappt">
                <ul>
                    <li>
                        «Der Eintrag wurde inzwischen geändert»: Jemand war
                        schneller. Laden Sie die Seite neu und ändern Sie
                        nochmals.
                    </li>
                    <li>
                        Etwas gelöscht? Es liegt im{' '}
                        <a href="/einstellungen/papierkorb">Papierkorb</a>.
                    </li>
                    <li>
                        Passwort vergessen: Die Administration Ihrer Schule
                        sendet Ihnen einen neuen Link.
                    </li>
                    <li>
                        Eine Zahl stimmt nicht: Prüfen Sie zuerst die{' '}
                        <a href="/einstellungen/vorgaben">
                            kantonalen Vorgaben
                        </a>{' '}
                        des Schuljahrs.
                    </li>
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
