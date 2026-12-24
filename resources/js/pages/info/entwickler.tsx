import InfoLayout, { InfoSection } from '@/layouts/info-layout';

const REPOSITORY = 'https://github.com/MarkusKeller8200/EduKSX-Staffing';

/** Entwicklerhinweise (W3), öffentlich: Aufbau, Einstieg, Schnittstelle. */
export default function Developers() {
    return (
        <InfoLayout
            title="Für Entwickler"
            lead="Aufbau, Einstieg und Schnittstelle von EduKSX-Staffing."
        >
            <InfoSection id="aufbau" title="Aufbau">
                <ul>
                    <li>
                        Laravel mit <code>eduksx/core</code>, React über Inertia
                        mit <code>@eduksx/ui</code>, PostgreSQL oder SQLite
                    </li>
                    <li>
                        <code>app/Planning</code> rechnet Stellenplan, Pensen
                        und Prüfregeln, ohne Datenbank und mit eigenen Tests.
                    </li>
                    <li>
                        <code>app/Api/Definitions</code> beschreibt jede
                        Ressource einmal. Daraus entstehen Prüfung, Formulare
                        und OpenAPI.
                    </li>
                    <li>
                        Das VZE-Tool füllt die Arbeitsmappe des Volksschulamts
                        im Browser. Die Datei verlässt den Computer nicht.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="api" title="Schnittstelle">
                <ul>
                    <li>
                        <a href="/api/docs">Interaktive Beschreibung</a> aller
                        Wege unter <code>/api/v1</code>
                    </li>
                    <li>
                        <a href="/openapi/staffing-v1.json">
                            OpenAPI 3.1 als Datei
                        </a>
                    </li>
                    <li>
                        <a href="/api/postman.json" download>
                            Sammlung für Postman
                        </a>
                    </li>
                </ul>
                <p>
                    Heute ist die Schnittstelle für die eigene Oberfläche
                    gedacht und braucht eine angemeldete Person. Zugänge für
                    andere Module folgen mit EduKSX-Ident. Fehler kommen als RFC
                    9457, ändernde Anfragen brauchen die Kopfzeile{' '}
                    <code>X-EduKSX-App: staffing</code> und beim Ändern{' '}
                    <code>If-Match</code>.
                </p>
            </InfoSection>
            <InfoSection id="ereignisse" title="Ereignisse">
                <p>
                    Beim Freigeben, Ändern und Anstellen eines Pensums entstehen{' '}
                    <code>staffing.release.created</code>,{' '}
                    <code>staffing.release.changed</code> und{' '}
                    <code>staffing.release.employed</code>, nur mit Kennungen
                    und ohne Namen.
                </p>
            </InfoSection>
            <InfoSection id="einstieg" title="Einstieg">
                <ul>
                    <li>
                        <a href={REPOSITORY}>Quellcode und Anleitung</a>
                    </li>
                    <li>
                        <a
                            href={`${REPOSITORY}/blob/main/docs/KONZEPT-STAFFING.md`}
                        >
                            Konzept
                        </a>
                    </li>
                    <li>
                        Sicherheitslücken bitte{' '}
                        <a href={`${REPOSITORY}/security`}>
                            vertraulich melden
                        </a>
                        , nie als öffentliches Issue.
                    </li>
                </ul>
            </InfoSection>
        </InfoLayout>
    );
}
