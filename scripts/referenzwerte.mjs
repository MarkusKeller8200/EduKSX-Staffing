/**
 * Referenzwerte für tests/Unit/CalculatorTest.php aus dem Prototyp erzeugen (STF-P-02):
 *   node scripts/referenzwerte.mjs ../EduKSX-Prototyp/prototypen/einsatzplanung/assets
 * Führt den Berechnungsteil von app.js mit den erfundenen Testdaten aus daten.js aus und schreibt Eingaben (Form von
 * App\Planning\PlanData) und Ergebnisse nach tests/fixtures/reference.json.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { runInNewContext } from 'node:vm';

const folder = process.argv[2];
const app = readFileSync(join(folder, 'app.js'), 'utf8');
const start = app.indexOf('const P = () => S.parameter;');
const end = app.indexOf(
    '  // ----',
    app.indexOf('function tagesstrukturRechnung'),
);
const code = `${readFileSync(join(folder, 'daten.js'), 'utf8')}
const S = window.STAFFING_DATEN; S.freigaben = {};
const person = (id) => S.personen.find((p) => p.id === id);
const zahl = (v) => String(Math.round(v)); const esc = String; const R = () => '';
${app.slice(start, end)}
out = { S, rechnung, stellenRechnung, budget, verbrauch, klassengroesse, tagesstrukturRechnung, personRessourcen, stand };`;
const box = { window: {}, out: null };
runInNewContext(code, box);
const { S, ...calc } = box.out;

const UNITS = { WL: 'weekly_lessons', '%': 'percent', WStd: 'weekly_hours' };
const GROUPS = {
    klasse: 'class_lesson',
    weitere: 'other_lesson',
    sp: 'special_needs',
    anstellung: 'position',
};
const RESOURCES = {
    ba: 'teaching',
    pool: 'pool',
    kommunal: 'municipal_lessons',
    daz: 'gsl',
    assistenz: 'assistance',
    sl: 'principal',
    betreuung: 'care',
    kommAnst: 'municipal_staff',
};
const AREAS = {
    Schule: 'school',
    Zusammenarbeit: 'collaboration',
    Weiterbildung: 'training',
    Flex: 'flex',
};
const by = (rows, map) =>
    Object.fromEntries(rows.map((row) => [row.id, map(row)]));
const number = (value) => (value == null ? null : Number(value));
const p = S.parameter;

const input = {
    parameters: {
        reference_year: p.stichjahr,
        hours_per_annual_lesson: p.faktorLektion,
        class_teacher_hours: p.klassenlehrperson,
        school_allowance_hours: p.pauschaleSchule,
        collaboration_allowance_hours: p.pauschaleZusammenarbeit,
        training_allowance_hours: p.pauschaleWeiterbildung,
        full_time_hours: 1890,
        induction_hours_per_lesson: 1.5,
        minimum_workload_percent: p.mindestpensum,
        maximum_workload_percent: p.maxPensum,
        minimum_teaching_share_percent: p.anteilUnterrichtMin,
        class_teacher_minimum_lessons: p.klpMindestlektionen,
        custodian_maximum_hours: p.kustodieMaxStunden,
        lessons_per_fte: p.lektionenJeVZE,
        base_value: p.basiswert,
        correction_factor: p.korrekturfaktor,
        principal_base_fte: p.slSockel,
        principal_per_fte: p.slJeVZE,
        principal_large_per_25_fte: p.slGrossJe25,
        design_pool_per_fte: p.gestaltungspoolJeVZE,
        coordination_per_fte: p.koordinationSekJeVZE,
        therapy_max_per_100_students: p.therapieMaxJe100,
        gsl_first_year_lessons: p.dazErstesJahrWL,
        gsl_following_year_lessons: p.dazFolgejahrWL,
        care_ratio: p.betreuungsschluessel,
        care_minimum_staff: p.mindestbesetzung,
        school_weeks: p.schulwochen,
        care_annual_hours: p.jahresarbeitszeitBetreuung,
    },
    ageBands: p.nettoJahresarbeitszeit.map((x) => ({
        maximum_age: x.bisAlter,
        net_hours: x.stunden,
        vacation_days: x.ferientage,
    })),
    classSizes: p.maxKlassengroesse,
    plan: {
        student_count: S.stellen.schuelerzahl,
        social_index: S.stellen.sozialindex,
        gsl_first_year_count: S.stellen.dazErstesJahr,
        gsl_following_year_count: S.stellen.dazFolgejahre,
    },
    people: by(S.personen, (x) => ({
        id: x.id,
        name: x.name,
        short_name: x.kuerzel,
        birth_on: x.geburtsdatum,
        agreed_workload_percent: number(x.bgSoll),
        is_in_induction: !!x.berufseinfuehrung,
    })),
    classes: by(S.klassen, (x) => ({
        id: x.id,
        code: x.id,
        grade: x.jahrgang,
        track: x.abteilung,
        student_count: x.schueler,
        fte: S.lektionentafeln[x.tafel].vze,
        class_lessons: S.lektionentafeln[x.tafel].wlKlasse,
        teachers: Object.fromEntries(
            x.klp.map((id) => [id, number(x.klpStunden?.[id])]),
        ),
    })),
    resources: by(S.ressourcen, (x) => ({
        id: x.id,
        code: RESOURCES[x.id],
        name: x.name,
        unit: UNITS[x.einheit],
        is_calculated: !!x.berechnet,
        is_cantonal: !!x.kantonal,
        budget: x.budget ?? 0,
    })),
    assignments: by(S.lektionen, (x) => ({
        id: x.id,
        group: GROUPS[x.gruppe],
        title:
            x.name || `${x.klasse ? `${x.klasse} ` : ''}${S.faecher[x.fach]}`,
        class_id: x.klasse || null,
        subject_id: x.fach ?? null,
        unit: UNITS[x.einheit ?? 'WL'],
        student_lessons: number(x.wlSus),
        teacher_amount: number(x.wlLp),
        is_half_class: x.halbklassen,
        is_first_semester: x.semester[0],
        is_second_semester: x.semester[1],
        hours_factor: number(x.faktor),
        resource_id: x.ressource,
        employment_type: null,
        allocations: Object.fromEntries(
            x.zuteilung.map((z) => [z.person, z.wl]),
        ),
    })),
    duties: by(S.gefaesse, (x) => ({
        id: x.id,
        name: x.name,
        area: AREAS[x.bereich],
        funding_type: x.art === 'zusatz' ? 'additional' : 'allowance',
        rule_type: x.regel === 'linear' ? 'linear' : 'fixed',
        hours: number(x.stunden),
        base_hours: number(x.sockel),
        base_up_to_lessons: number(x.sockelBis),
        full_from_lessons: number(x.gesamtAb),
        maximum_hours: number(x.max),
        session_count: number(x.anzahl),
        attendance_hours: number(x.praesenz),
        preparation_hours: number(x.vorbereitung),
        is_relief: x.vorzeichen === '-',
        is_custodianship: !!x.kustodie,
        is_compensated: !!x.entschaedigt,
        resource_id: x.ressource || null,
        participants: Object.fromEntries(
            x.teilnehmende.map((id) => [id, null]),
        ),
    })),
    offerings: S.angebote.map((x) => ({
        id: x.id,
        starts_at_time: x.von,
        ends_at_time: x.bis,
        child_count: x.kinder,
    })),
};

const s = calc.stellenRechnung();
const usage = calc.verbrauch('sl');
const care = calc.tagesstrukturRechnung();
const expected = {
    staffing: {
        fte: s.vze,
        lessons: s.wlBA,
        principal_fte: s.sl,
        pool_fte: s.pool,
        pool_lessons: s.wlPool,
        coordination_fte: s.koordination,
        therapy_maximum_fte: s.therapieMax,
        gsl_lessons: s.dazWL,
        classes_fte: s.bedarfKlassenVZE,
    },
    workloads: Object.fromEntries(
        S.personen.map((x) => {
            const r = calc.rechnung(x.id);

            return [
                x.id,
                {
                    net_annual_hours: r.njaz,
                    lessons: r.wl,
                    teaching_hours: r.unterrichtH,
                    class_teacher_hours: r.klpH,
                    additional_hours: r.zusatzH,
                    compensated_hours: r.entschaedigtH,
                    workload_percent: r.festProzent ? 0 : r.pensum,
                    municipal_percent: r.kommunalProzent ?? 0,
                    other_percent: r.weitereProzent,
                    total_percent: r.total,
                    teaching_share_percent: r.anteilU ?? 0,
                    flex_hours: r.flexH ?? 0,
                    reserve_hours: r.reserve ?? 0,
                    difference_hours: r.soll?.diffH ?? null,
                    areas: Object.fromEntries(
                        Object.entries(r.bereiche).map(([key, value]) => [
                            AREAS[key],
                            { target: value.soll, planned: value.verplant },
                        ]),
                    ),
                    findings: r.warnungen.map((w) =>
                        w.recht.slice(0, 2).join(' '),
                    ),
                    resources: calc.personRessourcen(x.id),
                    snapshot: (({ wl, stunden, pensum }) => ({
                        lessons: wl,
                        hours: stunden,
                        workload_percent: pensum,
                    }))(calc.stand(x.id)),
                },
            ];
        }),
    ),
    resources: Object.fromEntries(
        S.ressourcen.map((x) => [
            x.id,
            {
                budget: calc.budget(x),
                required: usage[x.id].bedarf,
                planned: usage[x.id].verplant,
            },
        ]),
    ),
    class_sizes: by(
        S.klassen,
        (x) =>
            ({ fehler: 'error', warnung: 'warning', erfolg: 'ok' })[
                calc.klassengroesse(x).cls
            ],
    ),
    care: {
        target_hours: care.sollH,
        target_percent: care.sollProzent,
        planned_percent: care.ist,
        staff: care.zeilen.map((x) => x.personal),
    },
};
writeFileSync(
    new URL('../tests/fixtures/reference.json', import.meta.url),
    `${JSON.stringify({ input, expected }, null, 1)}\n`,
);
