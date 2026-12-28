import InfoLayout, { InfoSection } from '@/layouts/info-layout';

type Props = {
    imprint: Record<
        'operator' | 'address' | 'contact' | 'privacy_contact',
        string | null
    >;
    retention: Record<
        | 'trash_days'
        | 'plan_years'
        | 'survey_years'
        | 'absence_years'
        | 'dossier_years',
        number
    >;
    /** Abkürzungen aus EduKSX-Glossary eingebunden? */
    glossary: boolean;
};

/** Datenschutzerklärung der Instanz (W6). Ändert mit jeder Funktion, die Personendaten anders bearbeitet. */
export default function Privacy({ imprint, retention, glossary }: Props) {
    return (
        <InfoLayout
            title="Datenschutz"
            lead="Was EduKSX-Staffing über Sie speichert, wozu, wie lange und wer es sieht."
        >
            <InfoSection id="stelle" title="Wer ist verantwortlich?">
                <p>
                    {imprint.operator
                        ? `Verantwortlich ist ${imprint.operator}.`
                        : 'Verantwortlich ist die Schule, die EduKSX-Staffing betreibt. Ihre Angaben fehlen noch im Impressum.'}{' '}
                    {imprint.privacy_contact
                        ? `Fragen zum Datenschutz: ${imprint.privacy_contact}.`
                        : 'Fragen richten Sie bitte an die Schulverwaltung.'}
                </p>
            </InfoSection>
            <InfoSection id="zweck" title="Wozu?">
                <p>
                    EduKSX-Staffing plant Klassen, Lektionen und Pensen der
                    Schule, damit der Stellenplan eingehalten und jede Person
                    richtig angestellt wird. Dazu gehören Gespräche und das
                    Personaldossier. Es gibt keine Ranglisten und keine
                    automatischen Entscheide über Personen.
                </p>
            </InfoSection>
            <InfoSection id="daten" title="Welche Daten?">
                <ul>
                    <li>
                        Konto: Name, Kürzel, E-Mail, Rolle, Schulen, Tag der
                        letzten Anmeldung. Das Passwort liegt nur als Prüfwert
                        vor.
                    </li>
                    <li>
                        Planung: Funktion, Geburtsdatum für die
                        Altersentlastung, vereinbartes Pensum, zugeteilte
                        Lektionen und Aufgaben, Berufsauftrag.
                    </li>
                    <li>
                        Passkeys, wenn Sie welche einrichten: Bezeichnung,
                        Kennung und öffentlicher Schlüssel, Zähler, Art der
                        Verbindung, ob er auf mehreren Geräten gilt, Tag der
                        Einrichtung und der letzten Verwendung. Fingerabdruck,
                        Gesicht und PIN bleiben auf Ihrem Gerät.
                    </li>
                    <li>
                        Pensenumfrage: Ihre Wünsche, Bemerkungen und Antworten
                        auf Fragen Ihrer Schule.
                    </li>
                    <li>
                        Ausfälle: Zeitraum, Vertretung und eine grobe Kategorie.
                        Nie eine Diagnose, es gibt dafür bewusst kein Feld.
                    </li>
                    <li>
                        Gespräche und Personaldossier: Datum, Titel, Notiz und
                        ein Verweis auf das Dokument in der Ablage der Schule.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="einsicht" title="Wer sieht was?">
                <ul>
                    <li>
                        Sie sehen Ihre Umfrage, Ihr freigegebenes Pensum und
                        freigegebene Gespräche und Einträge.
                    </li>
                    <li>
                        Die Schulleitung sieht Planung, Umfragen, Ausfälle,
                        Gespräche und Dossiers ihrer eigenen Schulen.
                    </li>
                    <li>
                        Die Schulverwaltung sieht die Planung aller Schulen und
                        die Ausfälle. Im Dossier sieht sie nur, was die
                        Anstellung betrifft oder für sie freigegeben ist.
                    </li>
                    <li>
                        Die Leitung Tagesstrukturen sieht nur Angebote und
                        zugeteilte Personen der Tagesstrukturen.
                    </li>
                    <li>
                        Die Administration verwaltet Konten und sieht kein
                        Dossier.
                    </li>
                    <li>
                        Ändert jemand anderes E-Mail, Rolle, Schulen oder
                        Anmeldung Ihres Kontos, erhalten Sie einen Hinweis in
                        der Anwendung. Hat Ihre Schule einen Mailserver
                        eingerichtet, kommt eine kurze E-Mail ohne Einzelheiten
                        dazu.
                    </li>
                </ul>
                <p>
                    Jede Einsicht in ein Dossier wird protokolliert. Die Daten
                    gehen an niemanden ausserhalb der Schule. Das VZE-Tool wird
                    im Browser der Schulleitung ausgefüllt und nicht übertragen.
                </p>
            </InfoSection>
            <InfoSection id="dauer" title="Wie lange?">
                <ul>
                    <li>
                        Planung und Pensen: {retention.plan_years} Jahre nach
                        dem Schuljahr
                    </li>
                    <li>Pensenumfragen: {retention.survey_years} Jahre</li>
                    <li>
                        Ausfälle und Stellvertretungen:{' '}
                        {retention.absence_years} Jahre
                    </li>
                    <li>
                        Gespräche und Dossier: {retention.dossier_years} Jahre
                        nach dem letzten Schuljahr an der Schule, einzelne
                        Kategorien kürzer
                    </li>
                    <li>
                        Gelöschtes: {retention.trash_days} Tage im Papierkorb
                    </li>
                </ul>
                <p>Danach löscht das Programm die Daten jede Nacht selbst.</p>
            </InfoSection>
            <InfoSection id="geraet" title="Was liegt auf meinem Gerät?">
                <p>
                    Ein Cookie für die Anmeldung und Ihre Einstellungen zur
                    Darstellung. EduKSX-Staffing misst keine Besuche.{' '}
                    {glossary
                        ? 'Damit es Abkürzungen erklären kann, lädt der Browser das Verzeichnis der Begriffe vom EduKSX-Glossary. Dieses sieht dabei Ihre IP-Adresse und die Adresse des Programms, aber nie, was Sie lesen oder schreiben.'
                        : 'Es lädt nichts von fremden Servern.'}
                </p>
            </InfoSection>
            <InfoSection id="rechte" title="Ihre Rechte">
                <p>
                    Es gilt das Gesetz über die Information und den Datenschutz
                    des Kantons Zürich (IDG). Freigegebene Daten laden Sie unter{' '}
                    <a href="/konto">Konto</a> selbst herunter. Einsicht in das
                    ganze Dossier und Auskunft, wer es gelesen hat, erhalten Sie
                    bei der Schulleitung. Falsches berichtigt die Schulleitung
                    oder die Schulverwaltung. Aufsicht hat die
                    Datenschutzbeauftragte des Kantons Zürich.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
