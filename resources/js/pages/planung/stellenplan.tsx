import { usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    buttonClasses,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useAction, ActionError } from '@/components/action-provider';
import { ConfirmButton, Figures, Panel, Section } from '@/components/kit';
import LawLink from '@/components/law';
import type { Law } from '@/components/law';
import { RecordButton } from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { etagOf } from '@/lib/api';
import { num } from '@/lib/format';
import type { Names, PageProps, PlanRecord } from '@/types/shared';
import type {
    ClassInfo,
    ClassRecord,
    Growth,
    ResourceUsage,
    Staffing,
} from '@/types/planning';

type Props = {
    calculation: {
        staffing: Staffing;
        growth: Growth | null;
        resources: ResourceUsage[];
    };
    parameters: Record<string, number>;
    people: Names;
    classes: ClassRecord[];
    class_info: Record<string, ClassInfo>;
};

/** Stellenplan mit nachvollziehbarem Rechnungsweg (STF-F-02) und Bestand der Klassen. */
export default function StaffingPlanPage({
    calculation,
    parameters: p,
    people,
    classes,
    class_info,
}: Props) {
    const { planning } = usePage<PageProps>().props;
    const plan = planning?.plan as PlanRecord;
    const s = calculation.staffing;
    const law = (act: string, paragraph: string, note = ''): Law => ({
        act,
        paragraph,
        note,
    });
    const steps: {
        label: string;
        way: string;
        value: string;
        law?: Law;
    }[] = [
        {
            label: 'VZE Berufsauftrag',
            way: `${plan.student_count} Schüler:innen × ${num(plan.social_index)} × ${num(p.correction_factor, 4)} / (${num(p.base_value, 4)} × 100)`,
            value: `${num(s.fte)} VZE`,
            law: law('LPG', '3'),
        },
        {
            label: 'Wochenlektionen',
            way: `${num(s.fte)} VZE × ${num(p.lessons_per_fte)} WL`,
            value: `${num(s.lessons)} WL`,
        },
        {
            label: 'Schulleitung',
            way: `${num(p.principal_base_fte, 4)} + ${num(s.fte)} × ${num(p.principal_per_fte, 4)}${s.fte >= 25 ? `, ab 25 VZE je 25 VZE + ${num(p.principal_large_per_25_fte, 4)}` : ''}`,
            value: `${num(s.principal_fte)} VZE`,
        },
        {
            label: 'Gestaltungspool',
            way: `${num(s.fte)} × ${num(p.design_pool_per_fte, 4)}`,
            value: `${num(s.pool_fte)} VZE (${num(s.pool_lessons)} WL)`,
        },
        ...(p.coordination_per_fte > 0
            ? [
                  {
                      label: 'Koordination Sekundarstufe',
                      way: `${num(s.fte)} × ${num(p.coordination_per_fte, 4)}`,
                      value: `${num(s.coordination_fte)} VZE`,
                  },
              ]
            : []),
        {
            label: 'Therapien höchstens',
            way: `${plan.student_count} / 100 × ${num(p.therapy_max_per_100_students, 4)} (geplant ${num(plan.therapy_fte)})`,
            value: `${num(s.therapy_maximum_fte)} VZE`,
        },
        {
            label: 'DaZ-Aufbauunterricht',
            way: `${plan.gsl_first_year_count} × ${num(p.gsl_first_year_lessons, 3)} + ${plan.gsl_following_year_count} × ${num(p.gsl_following_year_lessons, 3)}`,
            value: `${num(s.gsl_lessons)} WL`,
        },
        {
            label: 'Bedarf nach Lektionentafel',
            way: `Summe der VZE von ${classes.length} Klassen`,
            value: `${num(s.classes_fte)} VZE`,
        },
    ];

    return (
        <AppLayout
            title="Stellenplan"
            lead="Aus Schülerzahl, Sozialindex und den kantonalen Vorgaben entstehen die Vollzeiteinheiten (VZE)."
            actions={
                <>
                    <a
                        href="/planung/export"
                        download
                        className={buttonClasses({ variant: 'outline' })}
                    >
                        Als Excel exportieren
                    </a>
                    <RecordButton
                        resource="staffing-plans"
                        record={plan}
                        hidden={['school_id', 'school_year_id']}
                        label="Grundlagen ändern"
                        title="Grundlagen des Stellenplans"
                        variant="default"
                    />
                </>
            }
        >
            <Figures
                items={[
                    {
                        label: 'Schüler:innen',
                        value: plan.student_count,
                        hint: `${classes.reduce((sum, row) => sum + row.student_count, 0)} in den Klassen erfasst`,
                    },
                    {
                        label: 'Sozialindex',
                        value: num(plan.social_index),
                    },
                    { label: 'VZE Berufsauftrag', value: num(s.fte) },
                    {
                        label: 'VZE der Klassen',
                        value: num(s.classes_fte),
                        hint: 'nach Lektionentafel',
                    },
                ]}
            />
            <Section
                title="Rechnungsweg"
                description="Jeder Wert mit seiner Formel. Die Faktoren stehen unter «Kantonale Vorgaben»."
            >
                <Panel>
                    <Table scrollLabel="Rechnungsweg des Stellenplans">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Grösse</TableHead>
                                <TableHead>Rechnung</TableHead>
                                <TableHead numeric>Ergebnis</TableHead>
                                <TableHead>Grundlage</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {steps.map((step) => (
                                <TableRow key={step.label}>
                                    <TableCell className="font-medium">
                                        {step.label}
                                    </TableCell>
                                    <TableCell className="text-muted-foreground">
                                        {step.way}
                                    </TableCell>
                                    <TableCell
                                        numeric
                                        className="whitespace-nowrap"
                                    >
                                        {step.value}
                                    </TableCell>
                                    <TableCell>
                                        {step.law ? (
                                            <LawLink law={step.law} />
                                        ) : null}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </Panel>
            </Section>
            {calculation.growth ? (
                <GrowthSection
                    growth={calculation.growth}
                    plan={plan}
                    baseValue={p.base_value}
                />
            ) : null}
            {plan.coordinations.length > 0 ? (
                <Section title="Koordination">
                    <ul>
                        {plan.coordinations.map((entry) => (
                            <li key={entry.staff_member_id}>
                                {people[entry.staff_member_id]}:{' '}
                                {num(entry.fte, 4)} VZE
                            </li>
                        ))}
                    </ul>
                </Section>
            ) : null}
            <Section title="Klassen im Überblick">
                <Panel>
                    <Table scrollLabel="Klassen im Überblick">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Klasse</TableHead>
                                <TableHead numeric>Schüler:innen</TableHead>
                                <TableHead numeric>Höchstens</TableHead>
                                <TableHead numeric>WL Lehrpersonen</TableHead>
                                <TableHead numeric>zugeteilt</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {classes.map((row) => {
                                const info = class_info[row.id];

                                return (
                                    <TableRow key={row.id}>
                                        <TableCell className="font-medium">
                                            {row.code}
                                        </TableCell>
                                        <TableCell numeric>
                                            {row.student_count}
                                            {info.size.level !== 'ok' ? (
                                                <Badge
                                                    variant="warning"
                                                    className="ml-2"
                                                >
                                                    prüfen
                                                </Badge>
                                            ) : null}
                                        </TableCell>
                                        <TableCell numeric>
                                            {info.size.maximum ?? '–'}
                                        </TableCell>
                                        <TableCell numeric>
                                            {num(info.lessons.teacher_target)}
                                        </TableCell>
                                        <TableCell numeric>
                                            {num(
                                                info.lessons.teacher_allocated,
                                            )}
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                </Panel>
            </Section>
            <BudgetLock plan={plan} />
        </AppLayout>
    );
}

/** Kredit bei Zunahme der Schülerzahl nach dem Stichtag (ST-Z10). */
function GrowthSection({
    growth,
    plan,
    baseValue,
}: {
    growth: Growth;
    plan: PlanRecord;
    baseValue: number;
}) {
    const { students } = growth;

    return (
        <Section
            title="Veränderung nach dem Stichtag"
            description={`${plan.student_count} Schüler:innen am Stichtag, neu ${plan.updated_student_count}.`}
        >
            <Figures
                items={[
                    {
                        label: 'Schüler:innen',
                        value: students > 0 ? `+${students}` : students,
                    },
                    {
                        label: 'VZE',
                        value: num(growth.fte, 4),
                        hint: `${students} × ${num(plan.social_index)} / 100 / ${num(baseValue, 4)}`,
                    },
                    { label: 'Wochenlektionen', value: num(growth.lessons) },
                ]}
            />
            <Alert
                variant={growth.is_credit || students < 0 ? 'info' : undefined}
            >
                {growth.is_credit
                    ? 'Ab fünf zusätzlichen Schüler:innen ist ein Kredit aus dem Stellenpool möglich. Bitte beim Volksschulamt beantragen und danach als Mutation mit der Finanzierung «Stellenpool» erfassen.'
                    : students < 0
                      ? 'Bei weniger Schüler:innen kann der Kanton VZE zurückfordern.'
                      : 'Unter fünf zusätzlichen Schüler:innen gibt es keinen Kredit.'}
            </Alert>
        </Section>
    );
}

/** Budget-Sperre durch die Schulverwaltung (STF-F-13). */
export function BudgetLock({ plan }: { plan: PlanRecord }) {
    const { auth } = usePage<PageProps>().props;
    const action = useAction();
    const isLocked = plan.is_budget_locked;

    return (
        <Section
            title="Budget"
            description={
                isLocked
                    ? 'Gesperrt: Nur die Schulverwaltung ändert die Ressourcen.'
                    : 'Offen: Die Schulleitung kann die Ressourcen ändern.'
            }
        >
            <ActionError action={action} />
            {auth?.can['releases.employ'] ? (
                <ConfirmButton
                    label={isLocked ? 'Budget entsperren' : 'Budget sperren'}
                    title={isLocked ? 'Budget entsperren?' : 'Budget sperren?'}
                    description={
                        isLocked
                            ? 'Die Schulleitung kann die Ressourcen danach wieder ändern.'
                            : 'Die Schulleitung kann die Ressourcen danach nicht mehr ändern. Zuteilen geht weiterhin.'
                    }
                    confirmLabel={isLocked ? 'Entsperren' : 'Sperren'}
                    tone="default"
                    run={(run) =>
                        run.run(
                            'POST',
                            `org/staffing-plans/${plan.id}/budget-lock`,
                            {
                                body: { is_budget_locked: !isLocked },
                                etag: etagOf(plan),
                                done: isLocked
                                    ? 'Budget entsperrt'
                                    : 'Budget gesperrt',
                            },
                        )
                    }
                />
            ) : null}
        </Section>
    );
}
