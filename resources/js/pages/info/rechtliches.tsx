import InfoLayout, { InfoSection } from '@/layouts/info-layout';

/** Nutzungsbedingungen und Lizenzen (W7, W10). */
export default function Legal() {
    return (
        <InfoLayout
            title="Rechtliches"
            lead="Nutzung, Lizenz der Software und Lizenz der Daten."
        >
            <InfoSection id="nutzung" title="Nutzung">
                <ul>
                    <li>
                        EduKSX-Staffing ist für die Mitarbeitenden der Schule.
                        Das Konto gilt nur für Sie selbst.
                    </li>
                    <li>
                        Was Sie über andere Personen erfahren, untersteht dem
                        Amtsgeheimnis. Bitte laden Sie Dateien nur herunter,
                        wenn Sie sie brauchen, und löschen Sie sie danach.
                    </li>
                    <li>
                        Die Software gibt es ohne Gewähr. Massgebend sind das
                        Lehrpersonalrecht, die Verfügungen des Volksschulamts
                        und das Personalrecht der Schule.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="software" title="Software">
                <p>
                    EduKSX-Staffing ist freie Software unter der GNU Affero
                    General Public License, Version 3 oder neuer (AGPL-3.0). Der
                    Quellcode der laufenden Version ist in der Fusszeile
                    verlinkt. Bausteine anderer und ihre Lizenzen stehen im{' '}
                    <a href="https://github.com/MarkusKeller8200/EduKSX-Staffing/blob/main/docs/LIZENZEN.md">
                        Lizenzverzeichnis
                    </a>
                    .
                </p>
            </InfoSection>
            <InfoSection id="erlasse" title="Gesetzestexte">
                <p>
                    Die <a href="/hilfe/gesetze">Gesetzestexte</a> stammen aus
                    der Loseblattsammlung des Kantons Zürich. Rechtlich
                    verbindlich ist nur die amtliche Fassung.
                </p>
            </InfoSection>
            <InfoSection id="daten" title="Daten">
                <p>
                    Die Daten in EduKSX-Staffing sind Personendaten. Sie sind
                    nicht zur Weiternutzung freigegeben, auch nicht in Teilen
                    oder ohne Namen.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
