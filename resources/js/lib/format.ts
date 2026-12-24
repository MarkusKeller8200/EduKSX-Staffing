/** Zahlen und Daten für Menschen, Schweizer Schreibweise. */
const formats = new Map<number, Intl.NumberFormat>();

/** Zahl mit höchstens `digits` Nachkommastellen; «–» für fehlende Werte. */
export function num(value: number | null | undefined, digits = 2): string {
    if (value === null || value === undefined) {
        return '–';
    }
    let format = formats.get(digits);
    if (!format) {
        format = new Intl.NumberFormat('de-CH', {
            maximumFractionDigits: digits,
        });
        formats.set(digits, format);
    }
    const text = format.format(value);

    return text === '-0' ? '0' : text;
}

export const percent = (value: number | null | undefined): string =>
    value === null || value === undefined ? '–' : `${num(value, 1)} %`;

/** Differenz immer mit Vorzeichen, damit sie nicht nur über die Farbe spricht. */
export const signed = (value: number, digits = 2): string => {
    const text = num(Math.abs(value), digits);

    return text === '0' ? '0' : `${value > 0 ? '+' : '−'}${text}`;
};

/** «2027-08-01» als «01.08.2027»; nimmt auch Zeitpunkte. */
export function day(value: string | null | undefined): string {
    if (!value) {
        return '–';
    }
    const date = value.length > 10 ? localDate(value) : value;
    const [year, month, dayOfMonth] = date.split('-');

    return `${dayOfMonth}.${month}.${year}`;
}

const zone = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Europe/Zurich',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
});

/** Kalendertag eines Zeitpunkts in der Schweiz. */
export const localDate = (instant: string): string =>
    zone.format(new Date(instant));

export const today = (): string => zone.format(new Date());

export const WEEKDAYS = [
    'Montag',
    'Dienstag',
    'Mittwoch',
    'Donnerstag',
    'Freitag',
    'Samstag',
    'Sonntag',
];

export const UNITS: Record<string, string> = {
    weekly_lessons: 'WL',
    percent: '%',
    weekly_hours: 'WStd',
    hours: 'h',
    fte: 'VZE',
};

/** Namen zu Kennungen, alphabetisch und lesbar. */
export const names = (ids: string[], people: Record<string, string>): string =>
    ids
        .map((id) => people[id] ?? '')
        .filter((name) => name !== '')
        .toSorted((a, b) => a.localeCompare(b, 'de'))
        .join(', ');
