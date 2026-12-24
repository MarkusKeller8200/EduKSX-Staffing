import { usePage } from '@inertiajs/react';
import { Badge, Button, Dialog } from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import { useState } from 'react';
import DataList from '@/components/data-list';
import { ConfirmButton, Figures } from '@/components/kit';
import { RecordButton, useForm } from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { etagOf } from '@/lib/api';
import { day, num, percent } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { FormField, PageProps, Row } from '@/types/shared';
import type { WorkloadSummary } from '@/types/planning';

type Survey = Row & {
    staff_member_id: string;
    status: string;
    continuation: string | null;
    desired_workload_percent: number | null;
    invited_at: string | null;
    reminded_at: string | null;
    submitted_at: string | null;
};

const STATUS: Record<string, { text: string; variant: BadgeVariant }> = {
    invited: { text: 'Eingeladen', variant: 'outline' },
    in_progress: { text: 'In Arbeit', variant: 'info' },
    submitted: { text: 'Eingereicht', variant: 'warning' },
    applied: { text: 'Übernommen', variant: 'success' },
};

/** Pensenumfrage durchführen (STF-F-16): einladen, erinnern, lesen, übernehmen. */
export default function SurveyPage({
    surveys,
    workloads,
}: {
    surveys: Survey[];
    workloads: WorkloadSummary[];
}) {
    const { planning } = usePage<PageProps>().props;
    const spec = useForm('workload-surveys');
    const [openId, setOpenId] = useState<string | null>(null);
    const byMember = new Map(surveys.map((x) => [x.staff_member_id, x]));
    const rows = workloads
        .map((person) => ({
            id: person.staff_member_id,
            person,
            survey: byMember.get(person.staff_member_id),
        }))
        .toSorted((a, b) => a.person.name.localeCompare(b.person.name, 'de'));
    const waiting = rows.filter(
        ({ survey }) =>
            !survey || ['invited', 'in_progress'].includes(survey.status),
    );
    const count = (status: string): number =>
        surveys.filter((x) => x.status === status).length;
    const opened = rows.find((row) => row.id === openId);

    return (
        <AppLayout
            title="Pensenumfrage"
            lead="Wünsche für das nächste Schuljahr einholen und in die Planung übernehmen."
            actions={
                waiting.length > 0 ? (
                    <ConfirmButton
                        label="Einladen und erinnern"
                        variant="default"
                        size="default"
                        title="Alle Offenen einladen?"
                        description={`Betrifft ${waiting.length} Personen. Wer schon eingeladen ist, gilt als erinnert. Die Umfrage erscheint nach der Anmeldung auf der Übersicht; E-Mails versendet EduKSX-Staffing nicht.`}
                        confirmLabel="Einladen"
                        tone="default"
                        run={(action) =>
                            action.run(
                                'POST',
                                'org/workload-surveys/invitations',
                                {
                                    body: {
                                        staffing_plan_id: planning?.plan?.id,
                                        staff_member_ids: waiting.map(
                                            (row) => row.id,
                                        ),
                                    },
                                    done: 'Eingeladen',
                                },
                            )
                        }
                    />
                ) : null
            }
        >
            <Figures
                items={[
                    { label: 'Eingeladen', value: surveys.length },
                    {
                        label: 'Noch offen',
                        value: count('invited') + count('in_progress'),
                    },
                    { label: 'Eingereicht', value: count('submitted') },
                    { label: 'Übernommen', value: count('applied') },
                ]}
            />
            <DataList
                label="Umfrage je Person"
                rows={rows}
                empty="Noch keine Personen in dieser Planung."
                search={(row) => row.person.name}
                columns={[
                    {
                        key: 'name',
                        title: 'Name',
                        sort: (row) => row.person.name,
                        render: (row) => (
                            <span className="font-medium">
                                {row.person.name}
                            </span>
                        ),
                    },
                    {
                        key: 'status',
                        title: 'Stand',
                        sort: (row) => row.survey?.status ?? '',
                        render: ({ survey }) =>
                            survey ? (
                                <>
                                    <Badge
                                        variant={STATUS[survey.status].variant}
                                    >
                                        {STATUS[survey.status].text}
                                    </Badge>
                                    <span className="block text-xs text-muted-foreground">
                                        {survey.submitted_at
                                            ? `am ${day(survey.submitted_at)}`
                                            : survey.reminded_at
                                              ? `erinnert am ${day(survey.reminded_at)}`
                                              : `eingeladen am ${day(survey.invited_at)}`}
                                    </span>
                                </>
                            ) : (
                                <span className="text-muted-foreground">
                                    nicht eingeladen
                                </span>
                            ),
                    },
                    {
                        key: 'continuation',
                        title: 'Weiter',
                        render: ({ survey }) =>
                            labelOf(
                                spec?.fields.continuation.options,
                                survey?.continuation,
                            ),
                    },
                    {
                        key: 'wish',
                        title: 'Wunsch',
                        numeric: true,
                        sort: (row) =>
                            row.survey?.desired_workload_percent ?? -1,
                        render: ({ survey }) =>
                            percent(survey?.desired_workload_percent),
                    },
                    {
                        key: 'agreed',
                        title: 'Vereinbart',
                        numeric: true,
                        render: (row) => percent(row.person.agreed?.percent),
                    },
                ]}
                actions={({ id, person, survey }) =>
                    survey ? (
                        <>
                            <Button
                                size="sm"
                                variant="ghost"
                                aria-label={`Antworten von ${person.name}`}
                                onClick={() => setOpenId(id)}
                            >
                                Antworten
                            </Button>
                            <RecordButton
                                resource="workload-surveys"
                                record={survey}
                                hidden={['staff_member_id']}
                                label="Ergänzen"
                                title={`Umfrage von ${person.name}`}
                                ariaLabel={`Umfrage von ${person.name} ergänzen`}
                            />
                            {survey.status === 'submitted' ? (
                                <ConfirmButton
                                    label="Übernehmen"
                                    ariaLabel={`Wunsch von ${person.name} übernehmen`}
                                    title={`Wunsch von ${person.name} übernehmen?`}
                                    description={
                                        survey.desired_workload_percent === null
                                            ? 'Die Umfrage gilt danach als bearbeitet. Ein Wunschpensum ist nicht angegeben.'
                                            : `Das vereinbarte Pensum wird ${percent(survey.desired_workload_percent)}.`
                                    }
                                    confirmLabel="Übernehmen"
                                    tone="default"
                                    run={(action) =>
                                        action.run(
                                            'POST',
                                            `org/workload-surveys/${survey.id}/application`,
                                            {
                                                etag: etagOf(survey),
                                                done: 'Übernommen',
                                            },
                                        )
                                    }
                                />
                            ) : null}
                        </>
                    ) : null
                }
            />
            <Dialog
                open={opened !== undefined}
                onOpenChange={() => setOpenId(null)}
                title={`Umfrage von ${opened?.person.name ?? ''}`}
                size="lg"
            >
                {opened?.survey && spec ? (
                    <Answers survey={opened.survey} fields={spec.fields} />
                ) : null}
            </Dialog>
        </AppLayout>
    );
}

export function Answers({
    survey,
    fields,
}: {
    survey: Row;
    fields: Record<string, FormField>;
}) {
    const show = (field: FormField, value: unknown): string => {
        if (value === null || value === undefined || value === '') {
            return '–';
        }
        if (typeof value === 'number') {
            return num(value);
        }

        return field.options
            ? labelOf(field.options, value)
            : typeof value === 'string'
              ? value
              : '–';
    };

    return (
        <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2">
            {Object.entries(fields)
                .filter(([name]) => name !== 'staff_member_id')
                .map(([name, field]) => (
                    <div key={name}>
                        <dt className="text-sm text-muted-foreground">
                            {field.label}
                            {field.type === 'decimal' ? ` ${field.hint}` : ''}
                        </dt>
                        <dd className="whitespace-pre-line">
                            {show(field, survey[name])}
                        </dd>
                    </div>
                ))}
        </dl>
    );
}
