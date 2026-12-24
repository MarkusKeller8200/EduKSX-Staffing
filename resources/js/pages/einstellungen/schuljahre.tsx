import { Checkbox, Field, NativeSelect } from '@eduksx/ui';
import { useState } from 'react';
import DataList from '@/components/data-list';
import type { Column } from '@/components/data-list';
import { FormDialog, Section } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { PlanRecord, Row } from '@/types/shared';

type School = Row & {
    name: string;
    short_name: string | null;
    school_level: string;
};
type Year = Row & { name: string; starts_on: string; ends_on: string };
type Category = Row & {
    name: string;
    is_employment: boolean;
    retention_years: number | null;
    templates: { title: string }[];
};

/** Schulen, Schuljahre, Planungen mit Übernahme ins Folgejahr (STF-F-25) und Kategorien des Dossiers. */
export default function Schools({
    schools,
    years,
    plans,
    categories,
}: {
    schools: School[];
    years: Year[];
    plans: PlanRecord[];
    categories: Category[];
}) {
    const school = useForm('schools');
    const plan = useForm('staffing-plans');
    const canEditCategories = useForm('dossier-categories')?.can_write;
    const nameOf = (rows: (Row & { name: string })[], id: string): string =>
        rows.find((row) => row.id === id)?.name ?? '–';
    const actions = (resource: string, name: (row: Row) => string) =>
        function RowActions(row: Row) {
            return (
                <>
                    <RecordButton
                        resource={resource}
                        record={row}
                        ariaLabel={`${name(row)} ändern`}
                    />
                    <DeleteRecordButton
                        resource={resource}
                        record={row}
                        name={name(row)}
                    />
                </>
            );
        };
    const named = <T extends Row & { name: string }>(
        title: string,
    ): Column<T> => ({
        key: 'name',
        title,
        sort: (row) => row.name,
        render: (row) => <span className="font-medium">{row.name}</span>,
    });

    return (
        <AppLayout
            title="Schulen und Schuljahre"
            lead="Eine Planung gehört zu einer Schule und einem Schuljahr."
        >
            <Section
                title="Planungen"
                action={
                    <RecordButton
                        resource="staffing-plans"
                        label="Planung anlegen"
                        hidden={['coordinations', 'is_budget_locked']}
                        defaults={{ status: 'planning' }}
                    />
                }
            >
                <DataList
                    label="Planungen"
                    rows={plans}
                    empty="Noch keine Planung."
                    columns={[
                        {
                            key: 'school',
                            title: 'Schule',
                            sort: (row) => nameOf(schools, row.school_id),
                            render: (row) => (
                                <span className="font-medium">
                                    {nameOf(schools, row.school_id)}
                                </span>
                            ),
                        },
                        {
                            key: 'year',
                            title: 'Schuljahr',
                            sort: (row) => nameOf(years, row.school_year_id),
                            render: (row) => nameOf(years, row.school_year_id),
                        },
                        {
                            key: 'status',
                            title: 'Stand',
                            render: (row) =>
                                labelOf(
                                    plan?.fields.status.options,
                                    row.status,
                                ),
                        },
                    ]}
                    actions={(row) => (
                        <>
                            <RolloverButton
                                plan={row}
                                name={`${nameOf(schools, row.school_id)} ${nameOf(years, row.school_year_id)}`}
                                years={years.filter(
                                    (year) =>
                                        !plans.some(
                                            (other) =>
                                                other.school_id ===
                                                    row.school_id &&
                                                other.school_year_id ===
                                                    year.id,
                                        ),
                                )}
                            />
                            <DeleteRecordButton
                                resource="staffing-plans"
                                record={row}
                                name={`Planung ${nameOf(schools, row.school_id)} ${nameOf(years, row.school_year_id)}`}
                                description="Das geht nur, solange die Planung leer ist, und lässt sich nicht rückgängig machen."
                            />
                        </>
                    )}
                />
            </Section>
            <Section
                title="Schulen"
                action={
                    <RecordButton
                        resource="schools"
                        label="Schule erfassen"
                        variant="outline"
                    />
                }
            >
                <DataList
                    label="Schulen"
                    rows={schools}
                    empty="Noch keine Schule."
                    columns={[
                        named<School>('Schule'),
                        {
                            key: 'level',
                            title: 'Schulstufe',
                            render: (row) =>
                                labelOf(
                                    school?.fields.school_level.options,
                                    row.school_level,
                                ),
                        },
                    ]}
                    actions={actions('schools', (row) => String(row.name))}
                />
            </Section>
            <Section
                title="Schuljahre"
                action={
                    <RecordButton
                        resource="school-years"
                        label="Schuljahr erfassen"
                        variant="outline"
                    />
                }
            >
                <DataList
                    label="Schuljahre"
                    rows={years}
                    empty="Noch kein Schuljahr."
                    columns={[
                        named<Year>('Schuljahr'),
                        {
                            key: 'dates',
                            title: 'Dauer',
                            render: (row) =>
                                `${day(row.starts_on)} bis ${day(row.ends_on)}`,
                        },
                    ]}
                    actions={actions('school-years', (row) => String(row.name))}
                />
            </Section>
            {canEditCategories ? (
                <Section
                    title="Kategorien im Personaldossier"
                    description="Die Schulverwaltung sieht nur Kategorien zur Anstellung."
                    action={
                        <RecordButton
                            resource="dossier-categories"
                            label="Kategorie erfassen"
                            variant="outline"
                        />
                    }
                >
                    <DataList
                        label="Kategorien im Personaldossier"
                        rows={categories}
                        empty="Noch keine Kategorien."
                        columns={[
                            named<Category>('Kategorie'),
                            {
                                key: 'employment',
                                title: 'Betrifft die Anstellung',
                                render: (row) =>
                                    row.is_employment ? 'Ja' : 'Nein',
                            },
                            {
                                key: 'retention',
                                title: 'Aufbewahrung',
                                render: (row) =>
                                    row.retention_years === null
                                        ? 'wie das Dossier'
                                        : `${row.retention_years} Jahre`,
                            },
                            {
                                key: 'templates',
                                title: 'Vorlagen',
                                wideOnly: true,
                                render: (row) =>
                                    row.templates
                                        .map((x) => x.title)
                                        .join(', ') || '–',
                            },
                        ]}
                        actions={actions('dossier-categories', (row) =>
                            String(row.name),
                        )}
                    />
                </Section>
            ) : null}
        </AppLayout>
    );
}

/** Planung ins Folgejahr: Klassen steigen auf, Personen und Gefässe kommen mit (ST-A3). */
function RolloverButton({
    plan,
    name,
    years,
}: {
    plan: PlanRecord;
    name: string;
    years: Year[];
}) {
    const [yearId, setYearId] = useState('');
    const [withAllocations, setWithAllocations] = useState(false);

    return (
        <FormDialog
            label="Ins Folgejahr übernehmen"
            ariaLabel={`Planung ${name} ins Folgejahr übernehmen`}
            title="Planung ins Folgejahr übernehmen"
            description="Klassen steigen einen Jahrgang auf, Personen, Aufgaben und Ressourcen kommen mit. Die bisherige Planung bleibt, wie sie ist."
            submitLabel="Übernehmen"
            variant="ghost"
            onOpen={() => {
                setYearId('');
                setWithAllocations(false);
            }}
            save={(action) =>
                action.run('POST', `org/staffing-plans/${plan.id}/rollover`, {
                    body: {
                        school_year_id: yearId || null,
                        with_allocations: withAllocations,
                    },
                    done: 'Planung übernommen',
                })
            }
        >
            {({ errors }) => (
                <>
                    <Field
                        label="In welches Schuljahr"
                        hint={
                            years.length === 0
                                ? 'Bitte zuerst das neue Schuljahr erfassen.'
                                : 'Nur Schuljahre ohne Planung dieser Schule'
                        }
                        error={errors.school_year_id}
                        required
                    >
                        <NativeSelect
                            value={yearId}
                            onChange={(e) => setYearId(e.target.value)}
                        >
                            <option value="">Bitte wählen</option>
                            {years.map((year) => (
                                <option key={year.id} value={year.id}>
                                    {year.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Checkbox
                        label="Zuteilungen an Personen mitnehmen"
                        hint="Sonst sind alle Einsätze im neuen Jahr noch offen."
                        checked={withAllocations}
                        onChange={(e) => setWithAllocations(e.target.checked)}
                    />
                </>
            )}
        </FormDialog>
    );
}
