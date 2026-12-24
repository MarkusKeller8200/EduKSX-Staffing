import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    analyse,
    fill,
    matchClasses,
    plan,
    readClasses,
} from '../../resources/js/vze/vze-tool.ts';
import type { VzeData } from '../../resources/js/vze/vze-tool.ts';
import { XlsxTemplate } from '../../resources/js/vze/xlsx-template.ts';
import { workbook, zip } from './workbook.ts';
import type { TestCell } from './workbook.ts';

const UNIT = '001  Musterhausen Sek';
const open: TestCell = { open: true };

/** Nachgebaute Blätter mit den Zellen, die der Test braucht; das echte VZE-Tool liegt nicht im Repository. */
const template = (cells: Record<string, TestCell> = {}): Uint8Array =>
    workbook({
        Eingabe: { A2: { value: 'Schuljahr 2026/27' } },
        intern: {
            C1: { value: 'VSA 2.19' },
            C2: { value: 'Musterhausen' },
            C36: { value: '1' },
            D36: { value: 'Musterhausen Sek' },
        },
        [UNIT]: {
            E15: open,
            Y18: open,
            B27: open,
            D27: open,
            N27: open,
            Y27: open,
            Z27: open,
            N78: open,
            ...cells,
        },
        Schulleitung: { I6: open, B15: open, I15: open },
        'Kontrolle Sonderpädagogik': { B6: open, J6: open, N6: open },
    });

const DATA: VzeData = {
    school: 'Sekundarschule Musterhausen',
    school_year: '2026/27',
    school_level: 'secondary',
    classes: [
        {
            code: '1A',
            grade: 1,
            track: 'A',
            student_count: 22,
            teachers: 'Lea & Jonas <Muster>',
            lessons: 40,
            pool_lessons: 0,
        },
    ],
    pool_fte: 0.21,
    special_needs_lessons: 12,
    workload_increases: [],
    substitutions: [],
    principal: {
        fte: 0.52,
        coordination_fte: 0,
        people: [{ name: 'Petra Leitwerk', fte: 0.52 }],
        coordinators: [],
    },
    special_needs_teachers: [
        { name: 'Nina Schema', special_needs_lessons: 12, class_lessons: 0 },
    ],
};

void test('VZE-Tool erkennen, füllen und wieder lesen', async () => {
    const book = await XlsxTemplate.open(template());
    const analysis = await analyse(book);
    assert.equal(analysis.isKnown, true);
    assert.equal(analysis.municipality, 'Musterhausen');
    assert.deepEqual(
        analysis.units.map(({ sheet }) => sheet),
        [UNIT],
    );

    const { cells, notes } = plan(analysis.version, analysis.units[0], DATA);
    assert.deepEqual(notes, []);
    const { bytes, failed } = await fill(
        book,
        analysis.version,
        analysis.units[0],
        cells,
        true,
    );
    assert.deepEqual(failed, []);

    const saved = await XlsxTemplate.open(bytes);
    for (const { sheet, ref, value } of cells) {
        assert.equal(await saved.get(sheet, ref), value, `${sheet}!${ref}`);
    }
    assert.equal(await saved.get(UNIT, 'N27'), 22);
    assert.equal(await saved.get(UNIT, 'D27'), 'Lea & Jonas <Muster>');
    assert.equal(
        await saved.get(UNIT, 'Y27'),
        2,
        'Korrektur: 40 geplante statt 38 Lektionen',
    );
});

void test('gesperrte Zellen und Formeln bleiben unberührt', async () => {
    const formula = { open: true, raw: '<f>1+1</f><v>2</v>' };
    const book = await XlsxTemplate.open(
        template({ E15: { value: 9 }, Y27: formula }),
    );
    const analysis = await analyse(book);
    const { cells } = plan(analysis.version, analysis.units[0], DATA);
    const { bytes, failed } = await fill(
        book,
        analysis.version,
        analysis.units[0],
        cells,
        true,
    );
    assert.deepEqual(failed.map(({ ref }) => ref).toSorted(), ['E15', 'Y27']);
    const saved = await XlsxTemplate.open(bytes);
    assert.equal(await saved.get(UNIT, 'E15'), 9);
    assert.equal(await saved.get(UNIT, 'Y27'), 2);
});

void test('frühere Eingaben verschwinden beim Füllen', async () => {
    const book = await XlsxTemplate.open(
        template({ D28: { open: true, value: 'alte Klasse' } }),
    );
    const analysis = await analyse(book);
    const { bytes } = await fill(
        book,
        analysis.version,
        analysis.units[0],
        [],
        true,
    );
    assert.equal(await (await XlsxTemplate.open(bytes)).get(UNIT, 'D28'), null);
});

void test('unbekannte Abteilung und zu viele Klassen ergeben Hinweise', () => {
    const unit = { index: 1, name: 'Sek', label: UNIT, sheet: UNIT };
    const row = DATA.classes[0];
    assert.match(
        plan('VSA 2.19', unit, { ...DATA, classes: [{ ...row, track: 'X' }] })
            .notes[0],
        /von Hand/,
    );
    assert.match(
        plan('VSA 2.19', unit, {
            ...DATA,
            classes: Array.from({ length: 50 }, () => row),
        }).notes[0],
        /7 Einträge fehlen/,
    );
});

void test('andere Dateien werden mit klarem Grund abgelehnt', async () => {
    await assert.rejects(
        XlsxTemplate.open(new Uint8Array(100)),
        /keine Excel-Datei/,
    );
    await assert.rejects(
        XlsxTemplate.open(zip({ 'a.txt': 'x' })),
        /keine Excel-Arbeitsmappe/,
    );
    await assert.rejects(
        analyse(await XlsxTemplate.open(workbook({ Tabelle1: {} }))),
        /kein VZE-Tool/,
    );
});

void test('Kindergarten und Primarstufe: Schülerzahl je Jahrgang, Korrektur von Hand', () => {
    const unit = { index: 1, name: 'Prim', label: UNIT, sheet: UNIT };
    const row = { ...DATA.classes[0], track: null };
    const at = (level: VzeData['school_level'], grade: number) =>
        plan('VSA 2.19', unit, {
            ...DATA,
            school_level: level,
            classes: [{ ...row, code: 'X', grade }],
        });
    for (const [level, grade, ref] of [
        ['kindergarten', 1, 'F27'],
        ['kindergarten', 2, 'G27'],
        ['primary', 1, 'H27'],
        ['primary', 6, 'M27'],
    ] as const) {
        const { cells, notes } = at(level, grade);
        assert.deepEqual(
            cells.filter((x) => x.value === 22).map((x) => x.ref),
            [ref],
        );
        assert.equal(
            cells.some((x) => x.ref === 'Y27'),
            false,
        );
        assert.match(notes[0], /noch nicht mit dem Original/);
        assert.match(notes[1], /von Hand/);
    }
    assert.match(at('primary', 7).notes.join(' '), /keine Spalte/);
});

void test('ausgefülltes VZE-Tool: Klassen lesen und zuordnen', async () => {
    const book = await XlsxTemplate.open(
        template({
            D27: { open: true, value: 'Lea & Jonas <Muster>' },
            N27: { open: true, value: 24 },
            D28: { open: true, value: 'Unbekannt' },
            Q28: { open: true, value: 19 },
            D29: { open: true, value: 'Doppelt' },
            T29: { open: true, value: 10 },
            U29: { open: true, value: 8 },
            D30: { open: true, value: 'ohne Zahl' },
        }),
    );
    const { version, units } = await analyse(book);
    const found = await readClasses(book, version, units[0]);
    assert.deepEqual(
        found.map((x) => [x.row, x.grades.map((g) => g.key), x.student_count]),
        [
            [27, ['1A'], 24],
            [28, ['2A'], 19],
            [29, ['3A', '3B'], 18],
        ],
    );
    const row = DATA.classes[0];
    const classes = [
        row,
        { ...row, code: '2A', grade: 2, teachers: 'Anna' },
        { ...row, code: '3A', grade: 3, teachers: 'Ben' },
    ];
    // gemischte Klasse und mehrdeutige Jahrgänge ordnet die Person selbst zu
    assert.deepEqual(matchClasses(found, { ...DATA, classes }), {
        27: '1A',
        28: '2A',
    });
    assert.deepEqual(
        matchClasses(found, {
            ...DATA,
            classes: [...classes, { ...classes[1], code: '2Ab' }],
        }),
        { 27: '1A' },
    );
});
