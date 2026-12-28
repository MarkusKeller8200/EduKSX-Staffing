/** «Das ist neu» in Einfacher Sprache (KONZEPT-MODULVORLAGE W1), neueste Version zuerst. Ergänzen bei jedem Release. */
export type ReleaseNote = { version: string; title: string; points: string[] };

export const RELEASE_NOTES: ReleaseNote[] = [
    {
        version: '0.1.0',
        title: 'Die erste Version',
        points: [
            'Der Stellenplan rechnet aus, wie viele Stellen Ihre Schule hat und wie viele verplant sind.',
            'Sie planen Klassen, Lektionen und Aufgaben und teilen sie Personen zu.',
            'Das Programm prüft die Planung laufend und nennt den passenden Paragrafen.',
            'Lehrpersonen melden ihre Wünsche in der Pensenumfrage.',
            'Die Schulleitung gibt Pensen frei. Die Schulverwaltung sieht sofort, was sie anstellen muss.',
            'Das VZE-Tool des Volksschulamts wird in Ihrem Browser ausgefüllt.',
            'Stellvertretungen, Mutationen, Tagesstrukturen und Fristen haben ihren eigenen Platz.',
            'Gespräche und Personaldossier sind besonders geschützt. Jede Einsicht wird protokolliert.',
            'Diese Version ist zum Testen. Geben Sie noch keine echten Personendaten ein.',
        ],
    },
];
