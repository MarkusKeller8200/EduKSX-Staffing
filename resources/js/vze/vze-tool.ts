import type { CellValue, XlsxTemplate } from './xlsx-template.ts';

/**
 * VZE-Tool des Volksschulamts (Kanton Zürich) befüllen. Die Schulgemeinde erhält die Datei jedes Jahr vom VSA; hier
 * werden nur ihre Eingabezellen ausgefüllt. Die Datei bleibt im Browser, nichts wird hochgeladen.
 */
export type VzeData = {
    school: string;
    school_year: string;
    school_level: 'kindergarten' | 'primary' | 'secondary';
    classes: {
        code: string;
        grade: number;
        track: string | null;
        student_count: number;
        teachers: string;
        lessons: number;
        pool_lessons: number;
    }[];
    pool_fte: number;
    special_needs_lessons: number;
    workload_increases: { name: string; fte: number }[];
    substitutions: { lessons: number }[];
    principal: {
        fte: number;
        coordination_fte: number;
        people: { name: string; fte: number }[];
        coordinators: { name: string; fte: number }[];
    };
    special_needs_teachers: {
        name: string;
        special_needs_lessons: number;
        class_lessons: number;
    }[];
};

export type Unit = {
    index: number;
    name: string;
    label: string;
    sheet: string;
};

export type Analysis = {
    version: string;
    isKnown: boolean;
    schoolYear: string | null;
    municipality: string;
    units: Unit[];
};

export type Cell = {
    sheet: string;
    ref: string;
    value: CellValue;
    area: string;
    text: string;
};

type Level = VzeData['school_level'];

/** Spalten «A» bis «AV» als Liste. */
function columns(from: string, to: string): string[] {
    const number = (name: string): number =>
        Array.from(name).reduce((n, ch) => n * 26 + ch.charCodeAt(0) - 64, 0);
    const name = (n: number): string =>
        n === 0
            ? ''
            : name(Math.floor((n - 1) / 26)) +
              String.fromCharCode(65 + ((n - 1) % 26));
    const start = number(from);

    return Array.from({ length: number(to) - start + 1 }, (_, i) =>
        name(start + i),
    );
}

const range = (from: number, to: number): number[] =>
    Array.from({ length: to - from + 1 }, (_, i) => from + i);

/** Zellbelegung je Version (Zelle intern!C1). Für eine neue Version den Eintrag kopieren und jede Zelle prüfen. */
const LAYOUTS = {
    'VSA 2.19': {
        schoolYear: '2026/27',
        units: { first: 36, count: 37 },
        poolFte: 'E15',
        poolForClasses: {
            kindergarten: 'W18',
            primary: 'X18',
            secondary: 'Y18',
        },
        classes: {
            from: 27,
            to: 69,
            building: 'B',
            name: 'D',
            special: 'E',
            correction: 'Y',
            pool: 'Z',
            students: columns('F', 'V'),
            subjects: columns('AJ', 'AV'),
        },
        /**
         * Je Stufe: Jahrgang, auf der Sekundarstufe mit Abteilung. Kindergarten und Primarstufe sind aus der Lage der
         * übrigen Stufenspalten (F, H, N) abgeleitet und noch nicht mit dem Original verglichen (ST-Z26).
         */
        studentColumn: {
            kindergarten: { '1': 'F', '2': 'G' },
            primary: {
                '1': 'H',
                '2': 'I',
                '3': 'J',
                '4': 'K',
                '5': 'L',
                '6': 'M',
            },
            secondary: {
                '1A': 'N',
                '1B': 'O',
                '1C': 'P',
                '2A': 'Q',
                '2B': 'R',
                '2C': 'S',
                '3A': 'T',
                '3B': 'U',
                '3C': 'V',
            },
        } as Record<Level, Record<string, string>>,
        standardLessons: {
            '1A': 38,
            '1B': 38,
            '1C': 38,
            '2A': 37,
            '2B': 37,
            '2C': 37,
            '3A': 20,
            '3B': 21,
            '3C': 21,
        } as Record<string, number | undefined>,
        specialNeeds: { lessons: 78, pool: 80 },
        levelColumn: { kindergarten: 'F', primary: 'H', secondary: 'N' },
        increases: { from: 90, to: 92, name: 'B' },
        substitutions: { from: 99, to: 118, column: 'B' },
        principal: {
            sheet: 'Schulleitung',
            block: 25,
            assigned: {
                column: 'I',
                principal: 6,
                pool: 7,
                coordination: 8,
                municipal: 9,
            },
            from: 15,
            to: 23,
            name: 'B',
            fte: 'I',
            vacant: 'J',
            remark: 'K',
            teacherName: 'L',
            teacherFte: 'N',
            teacherVacant: 'O',
            teacherPrincipal: 'P',
            teacherCoordination: 'Q',
        },
        specialNeedsControl: {
            sheet: 'Kontrolle Sonderpädagogik',
            block: 33,
            from: 6,
            to: 34,
            name: 'B',
            lessons: 'J',
            classLessons: 'N',
            others: ['C', 'K', 'L', 'P', 'Q'],
        },
    },
};

type Version = keyof typeof LAYOUTS;

const round = (value: number): number => Math.round(value * 100) / 100;

const text = (value: CellValue): string =>
    value === null ? '' : String(value).trim();

export async function analyse(book: XlsxTemplate): Promise<Analysis> {
    if (!book.has('intern') || !book.has('Eingabe')) {
        throw new Error(
            'Das ist kein VZE-Tool des Volksschulamts: Die Blätter «Eingabe» und «intern» fehlen.',
        );
    }
    const version = text(await book.get('intern', 'C1'));
    const isKnown = version in LAYOUTS;
    const layout = LAYOUTS[isKnown ? (version as Version) : 'VSA 2.19'];
    const units: Unit[] = [];
    for (let i = 0; i < layout.units.count; i++) {
        const row = layout.units.first + i;
        const code = text(await book.get('intern', `C${row}`));
        if (code === '') {
            continue;
        }
        const name = text(await book.get('intern', `D${row}`));
        const label = `${code.padStart(3, '0')}  ${name}`;
        const sheet = book.has(label) ? label : `SE${i + 1}`;
        if (book.has(sheet)) {
            units.push({ index: i + 1, name, label, sheet });
        }
    }

    return {
        version,
        isKnown,
        schoolYear: isKnown
            ? layout.schoolYear
            : (/\d{4}\/\d{2}/.exec(
                  text(await book.get('Eingabe', 'A2')),
              )?.[0] ?? null),
        municipality: text(await book.get('intern', 'C2')),
        units,
    };
}

/** Was in welche Zelle kommt, mit Hinweisen zu allem, was das Tool nicht aufnimmt. */
export function plan(
    version: string,
    unit: Unit,
    data: VzeData,
): { cells: Cell[]; notes: string[] } {
    const layout = LAYOUTS[version as Version];
    const cells: Cell[] = [];
    const notes: string[] = [];
    const level: Level = data.school_level;
    const put = (
        sheet: string,
        ref: string,
        value: CellValue,
        area: string,
        label: string,
    ): void => {
        if (value !== null && value !== '' && value !== 0) {
            cells.push({ sheet, ref, value, area, text: label });
        }
    };
    const fit = <T>(rows: T[], from: number, to: number, what: string): T[] => {
        const room = to - from + 1;
        if (rows.length > room) {
            notes.push(
                `${what}: Das VZE-Tool hat ${room} Zeilen, ${rows.length - room} Einträge fehlen. Bitte zusammenfassen.`,
            );
        }

        return rows.slice(0, room);
    };

    put(
        unit.sheet,
        layout.poolFte,
        round(data.pool_fte),
        'Gestaltungspool',
        'Zuteilung an die Schule (VZE)',
    );
    const { classes } = layout;
    if (level !== 'secondary' && data.classes.length > 0) {
        notes.push(
            'Kindergarten und Primarstufe: Die Spalten der Jahrgänge sind noch nicht mit dem Original verglichen. Bitte in Excel prüfen, ob jede Schülerzahl beim richtigen Jahrgang steht.',
            `Kindergarten und Primarstufe: Die Spalte ${classes.correction} (Korrektur in WL) bitte von Hand ausfüllen, die Standardlektionen des VZE-Tools sind nicht hinterlegt.`,
        );
    }
    let poolLessons = 0;
    fit(data.classes, classes.from, classes.to, 'Klassen').forEach((row, i) => {
        const at = classes.from + i;
        const key =
            level === 'secondary'
                ? `${row.grade}${row.track ?? ''}`
                : String(row.grade);
        const column = layout.studentColumn[level][key];
        const standard = layout.standardLessons[key];
        const area = 'Klassenbildung';
        const label = `Klasse ${row.code}`;
        if (!column) {
            notes.push(
                `${label}: Für Jahrgang und Abteilung «${key}» ist keine Spalte hinterlegt. Bitte von Hand eintragen.`,
            );

            return;
        }
        put(
            unit.sheet,
            classes.building + at,
            unit.label,
            area,
            `${label}: Schulhaus`,
        );
        put(
            unit.sheet,
            classes.name + at,
            row.teachers || label,
            area,
            `${label}: Klassenlehrperson`,
        );
        put(
            unit.sheet,
            column + at,
            row.student_count,
            area,
            `${label}: Schülerzahl`,
        );
        if (level === 'secondary' && standard !== undefined) {
            put(
                unit.sheet,
                classes.correction + at,
                round((row.lessons || standard) - standard),
                area,
                `${label}: Korrektur in WL (${round(row.lessons)} geplant, Standard ${standard})`,
            );
        }
        put(
            unit.sheet,
            classes.pool + at,
            round(row.pool_lessons),
            area,
            `${label}: Unterricht aus dem Gestaltungspool in WL`,
        );
        poolLessons += row.pool_lessons;
    });
    // 27.3 WL je VZE rechnet das Tool selbst so um
    put(
        unit.sheet,
        layout.poolForClasses[level],
        round(poolLessons / 27.3),
        'Gestaltungspool',
        'Gestaltungspool in der Klassenplanung (VZE)',
    );
    put(
        unit.sheet,
        layout.levelColumn[level] + layout.specialNeeds.lessons,
        round(data.special_needs_lessons),
        'Integrative Förderung',
        'IF in Wochenlektionen',
    );
    fit(
        data.workload_increases,
        layout.increases.from,
        layout.increases.to,
        'Erhöhung Beschäftigungsgrad',
    ).forEach((row, i) => {
        const at = layout.increases.from + i;
        put(
            unit.sheet,
            layout.increases.name + at,
            row.name,
            'Gestaltungspool',
            'Erhöhung Beschäftigungsgrad: Name',
        );
        put(
            unit.sheet,
            layout.levelColumn[level] + at,
            round(row.fte),
            'Gestaltungspool',
            `Erhöhung Beschäftigungsgrad ${row.name} (VZE)`,
        );
    });
    fit(
        data.substitutions,
        layout.substitutions.from,
        layout.substitutions.to,
        'Vikariate',
    ).forEach((row, i) =>
        put(
            unit.sheet,
            layout.substitutions.column + (layout.substitutions.from + i),
            round(row.lessons),
            'Gestaltungspool',
            'Vikariat aus dem Gestaltungspool: Lektionen',
        ),
    );

    const p = layout.principal;
    const shift = p.block * (unit.index - 1);
    put(
        p.sheet,
        p.assigned.column + (p.assigned.principal + shift),
        round(data.principal.fte),
        'Schulleitung',
        'Zugeteilte VZE Schulleitung',
    );
    put(
        p.sheet,
        p.assigned.column + (p.assigned.coordination + shift),
        round(data.principal.coordination_fte),
        'Schulleitung',
        'Zugeteilte VZE Koordination Sekundarschule',
    );
    fit(data.principal.people, p.from, p.to, 'Schulleitung').forEach(
        (row, i) => {
            const at = p.from + i + shift;
            put(p.sheet, p.name + at, row.name, 'Schulleitung', 'Name');
            put(
                p.sheet,
                p.fte + at,
                round(row.fte),
                'Schulleitung',
                `VZE ${row.name}`,
            );
        },
    );
    fit(data.principal.coordinators, p.from, p.to, 'Koordination').forEach(
        (row, i) => {
            const at = p.from + i + shift;
            put(
                p.sheet,
                p.teacherName + at,
                row.name,
                'Schulleitung',
                'Name Lehrperson',
            );
            put(
                p.sheet,
                p.teacherFte + at,
                round(row.fte),
                'Schulleitung',
                `VZE ${row.name}`,
            );
            put(
                p.sheet,
                p.teacherCoordination + at,
                'x',
                'Schulleitung',
                `${row.name}: Koordination Sekundarschule`,
            );
        },
    );

    const s = layout.specialNeedsControl;
    if (level === 'secondary') {
        fit(
            data.special_needs_teachers,
            s.from,
            s.to,
            'Kontrolle Sonderpädagogik',
        ).forEach((row, i) => {
            const at = s.from + i + s.block * (unit.index - 1);
            put(
                s.sheet,
                s.name + at,
                row.name,
                'Kontrolle Sonderpädagogik',
                'Lehrperson',
            );
            put(
                s.sheet,
                s.lessons + at,
                round(row.special_needs_lessons),
                'Kontrolle Sonderpädagogik',
                `IF in WL ${row.name}`,
            );
            put(
                s.sheet,
                s.classLessons + at,
                round(row.class_lessons),
                'Kontrolle Sonderpädagogik',
                `Regelklasse in WL ${row.name}`,
            );
        });
    }

    return { cells, notes };
}

export type FoundClass = {
    row: number;
    /** Klassenlehrperson oder Klasse, wie im VZE-Tool eingetragen */
    name: string;
    /** «1A» auf der Sekundarstufe, sonst Jahrgang; mehrere bei gemischten Klassen */
    grades: { level: Level; key: string }[];
    student_count: number;
};

/** Klassen einer Schuleinheit aus einem ausgefüllten VZE-Tool lesen (ST-Z26). */
export async function readClasses(
    book: XlsxTemplate,
    version: string,
    unit: Unit,
): Promise<FoundClass[]> {
    const { classes, studentColumn } = LAYOUTS[version as Version];
    const columnOf = (Object.keys(studentColumn) as Level[]).flatMap((level) =>
        Object.entries(studentColumn[level]).map(([key, column]) => ({
            level,
            key,
            column,
        })),
    );
    const found: FoundClass[] = [];
    for (const row of range(classes.from, classes.to)) {
        const grades: FoundClass['grades'] = [];
        let count = 0;
        for (const { level, key, column } of columnOf) {
            const value = Number(
                (await book.get(unit.sheet, column + row)) ?? 0,
            );
            if (value > 0) {
                grades.push({ level, key });
                count += value;
            }
        }
        if (count > 0) {
            found.push({
                row,
                name: text(await book.get(unit.sheet, classes.name + row)),
                grades,
                student_count: count,
            });
        }
    }

    return found;
}

/**
 * Zeilen des VZE-Tools den Klassen der Planung zuordnen: über den Namen, sonst über den Jahrgang, wenn er auf beiden
 * Seiten nur einmal offen ist. Alles andere wählt die Person selbst.
 */
export function matchClasses(
    found: FoundClass[],
    data: VzeData,
): Record<number, string> {
    const result: Record<number, string> = {};
    const open = new Set(data.classes.map((x) => x.code));
    const take = (row: FoundClass, code: string): void => {
        result[row.row] = code;
        open.delete(code);
    };
    const keyOf = (x: VzeData['classes'][number]): string =>
        data.school_level === 'secondary'
            ? `${x.grade}${x.track ?? ''}`
            : String(x.grade);
    const gradeOf = (x: FoundClass): string | null =>
        x.grades.length === 1 && x.grades[0].level === data.school_level
            ? x.grades[0].key
            : null;
    for (const row of found) {
        const same = data.classes.filter(
            (x) =>
                open.has(x.code) &&
                row.name !== '' &&
                [x.teachers, x.code, `Klasse ${x.code}`].includes(row.name),
        );
        if (same.length === 1) {
            take(row, same[0].code);
        }
    }
    const left = found.filter((x) => !(x.row in result));
    const candidates = data.classes.filter((x) => open.has(x.code));
    for (const row of left) {
        const key = gradeOf(row);
        const same = candidates.filter((x) => keyOf(x) === key);
        if (
            key !== null &&
            same.length === 1 &&
            left.filter((x) => gradeOf(x) === key).length === 1
        ) {
            take(row, same[0].code);
        }
    }

    return result;
}

/** Alle Eingabezellen der Schuleinheit, die `plan` beschreiben kann; sie werden vor dem Ausfüllen geleert. */
function inputs(version: string, unit: Unit): [string, string][] {
    const layout = LAYOUTS[version as Version];
    const { classes: c, principal: p, specialNeedsControl: s } = layout;
    const levels = Object.values(layout.levelColumn);
    const own = [
        layout.poolFte,
        ...Object.values(layout.poolForClasses),
        ...range(c.from, c.to).flatMap((row) =>
            [
                c.building,
                c.name,
                c.special,
                c.correction,
                c.pool,
                ...c.students,
                ...c.subjects,
            ].map((column) => column + row),
        ),
        ...Object.values(layout.specialNeeds).flatMap((row) =>
            levels.map((column) => column + row),
        ),
        ...range(layout.increases.from, layout.increases.to).flatMap((row) =>
            [layout.increases.name, ...levels].map((column) => column + row),
        ),
        ...range(layout.substitutions.from, layout.substitutions.to).map(
            (row) => layout.substitutions.column + row,
        ),
    ];
    const shift = p.block * (unit.index - 1);
    const { column, ...assigned } = p.assigned;
    const principal = [
        ...Object.values(assigned).map((row) => column + (row + shift)),
        ...range(p.from + shift, p.to + shift).flatMap((row) =>
            [
                p.name,
                p.fte,
                p.vacant,
                p.remark,
                p.teacherName,
                p.teacherFte,
                p.teacherVacant,
                p.teacherPrincipal,
                p.teacherCoordination,
            ].map((x) => x + row),
        ),
    ];
    const control = range(s.from, s.to).flatMap((row) =>
        [s.name, s.lessons, s.classLessons, ...s.others].map(
            (x) => x + (row + s.block * (unit.index - 1)),
        ),
    );

    return [
        ...own.map((ref): [string, string] => [unit.sheet, ref]),
        ...principal.map((ref): [string, string] => [p.sheet, ref]),
        ...control.map((ref): [string, string] => [s.sheet, ref]),
    ];
}

/** Vorlage befüllen; liefert die Datei und die Zellen, die sich nicht schreiben liessen. */
export async function fill(
    book: XlsxTemplate,
    version: string,
    unit: Unit,
    cells: Cell[],
    isCleared: boolean,
): Promise<{ bytes: Uint8Array; failed: Cell[] }> {
    if (isCleared) {
        for (const [sheet, ref] of inputs(version, unit)) {
            if (book.has(sheet)) {
                await book.set(sheet, ref, null);
            }
        }
    }
    const failed: Cell[] = [];
    for (const cell of cells) {
        if (!(await book.set(cell.sheet, cell.ref, cell.value))) {
            failed.push(cell);
        }
    }

    return { bytes: await book.save(), failed };
}
