import { Alert, Badge, Button, Dialog, Field, Input } from '@eduksx/ui';
import { useState } from 'react';
import { ActionError, useAction } from '@/components/action-provider';
import DataList from '@/components/data-list';
import { FormDialog } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { api, etagOf } from '@/lib/api';
import { day, num, percent, today } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { Names, Row } from '@/types/shared';

type Absence = Row & {
    staff_member_id: string;
    reason: string;
    valid_from: string;
    valid_until: string;
    weekly_lessons: number;
    substitute_id: string | null;
    funding: string;
    status: string;
    reports: { held_on: string; lessons: number }[];
};

/** Ausfälle mit Vertretung und Tagesrapport (STF-F-17). Der Grund ist nur eine Kategorie, nie eine Diagnose. */
export default function Absences({
    absences,
    people,
}: {
    absences: Absence[];
    people: Names;
}) {
    const spec = useForm('absences');
    const options = (name: string) => spec?.fields[name].options;
    const rows = absences.toSorted((a, b) =>
        b.valid_from.localeCompare(a.valid_from),
    );

    return (
        <AppLayout
            title="Stellvertretungen"
            lead="Ausfälle, Vertretung und gehaltene Lektionen. Bitte beim Grund nie eine Diagnose festhalten."
            actions={
                <RecordButton
                    resource="absences"
                    label="Ausfall erfassen"
                    hidden={['reports']}
                    defaults={{ status: 'recorded', funding: 'short_term' }}
                />
            }
        >
            <DataList
                label="Ausfälle und Stellvertretungen"
                rows={rows}
                empty="Keine Ausfälle erfasst."
                search={(row) =>
                    `${people[row.staff_member_id]} ${people[row.substitute_id ?? ''] ?? ''}`
                }
                columns={[
                    {
                        key: 'person',
                        title: 'Abwesend',
                        sort: (row) => people[row.staff_member_id],
                        render: (row) => (
                            <>
                                <span className="font-medium">
                                    {people[row.staff_member_id]}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {labelOf(options('reason'), row.reason)}
                                </span>
                            </>
                        ),
                    },
                    {
                        key: 'time',
                        title: 'Zeitraum',
                        sort: (row) => row.valid_from,
                        render: (row) =>
                            `${day(row.valid_from)} bis ${day(row.valid_until)}`,
                    },
                    {
                        key: 'substitute',
                        title: 'Vertretung',
                        render: (row) =>
                            row.substitute_id ? (
                                people[row.substitute_id]
                            ) : (
                                <strong>noch offen</strong>
                            ),
                    },
                    {
                        key: 'lessons',
                        title: 'WL',
                        numeric: true,
                        render: (row) => num(row.weekly_lessons),
                    },
                    {
                        key: 'held',
                        title: 'Gehalten',
                        numeric: true,
                        render: (row) =>
                            num(
                                row.reports.reduce(
                                    (sum, x) => sum + x.lessons,
                                    0,
                                ),
                            ),
                    },
                    {
                        key: 'funding',
                        title: 'Finanzierung',
                        wideOnly: true,
                        render: (row) =>
                            labelOf(options('funding'), row.funding),
                    },
                    {
                        key: 'status',
                        title: 'Stand',
                        sort: (row) => row.status,
                        render: (row) => labelOf(options('status'), row.status),
                    },
                ]}
                actions={
                    spec?.can_write
                        ? (row) => (
                              <>
                                  <SuggestionsButton
                                      absence={row}
                                      name={people[row.staff_member_id]}
                                  />
                                  <ReportButton
                                      absence={row}
                                      name={people[row.staff_member_id]}
                                  />
                                  <RecordButton
                                      resource="absences"
                                      record={row}
                                      ariaLabel={`Ausfall von ${people[row.staff_member_id]} ändern`}
                                  />
                                  <DeleteRecordButton
                                      resource="absences"
                                      record={row}
                                      name={`Ausfall von ${people[row.staff_member_id]}`}
                                  />
                              </>
                          )
                        : undefined
                }
            />
        </AppLayout>
    );
}

type Suggestion = {
    staff_member_id: string;
    name: string;
    is_pool: boolean;
    subjects: string[];
    total_percent: number;
    free_lessons: number;
    blocked_times: string | null;
};

/** Vorschläge aus der eigenen Planung (ST-J6); entscheiden muss die Schulleitung. */
function SuggestionsButton({
    absence,
    name,
}: {
    absence: Absence;
    name: string;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [error, setError] = useState('');
    const [found, setFound] = useState<{
        subjects: string[];
        data: Suggestion[];
    } | null>(null);
    const action = useAction();
    const open = async (): Promise<void> => {
        setIsOpen(true);
        setFound(null);
        setError('');
        action.reset();
        const result = await api<{ subjects: string[]; data: Suggestion[] }>(
            'GET',
            `org/absences/${absence.id}/substitutes`,
        );
        setFound(result.data);
        setError(result.detail);
    };

    return (
        <>
            <Button
                size="sm"
                variant="ghost"
                aria-label={`Vorschläge für die Vertretung von ${name}`}
                onClick={() => void open()}
            >
                Vorschläge
            </Button>
            <Dialog
                open={isOpen}
                onOpenChange={setIsOpen}
                title={`Vertretung für ${name}`}
                description={`${num(absence.weekly_lessons)} WL, ${day(absence.valid_from)} bis ${day(absence.valid_until)}${found && found.subjects.length > 0 ? `. Fächer: ${found.subjects.join(', ')}` : ''}. Vorgeschlagen werden Personen dieser Planung, die in der Zeit nicht selbst fehlen oder vertreten.`}
                size="lg"
            >
                <ActionError action={action} />
                {error ? (
                    <Alert variant="destructive" announce>
                        {error}
                    </Alert>
                ) : found === null ? (
                    <p role="status" className="text-muted-foreground">
                        Vorschläge werden gesucht …
                    </p>
                ) : found.data.length === 0 ? (
                    <p className="text-muted-foreground">
                        Niemand in dieser Planung passt.
                    </p>
                ) : (
                    <ul className="flex flex-col divide-y divide-border">
                        {found.data.map((x) => (
                            <li
                                key={x.staff_member_id}
                                className="flex flex-wrap items-center justify-between gap-2 py-3"
                            >
                                <div className="min-w-0">
                                    <span className="font-medium">
                                        {x.name}
                                    </span>{' '}
                                    {x.is_pool ? (
                                        <Badge variant="info">Pool</Badge>
                                    ) : null}
                                    <span className="block text-sm text-muted-foreground">
                                        {[
                                            x.subjects.length > 0
                                                ? `Fächer: ${x.subjects.join(', ')}`
                                                : 'keine gemeinsamen Fächer',
                                            `Pensum ${percent(x.total_percent)}`,
                                            `noch ${num(x.free_lessons)} WL möglich`,
                                        ].join(' · ')}
                                    </span>
                                    {x.blocked_times ? (
                                        <span className="block text-sm">
                                            Sperrzeiten: {x.blocked_times}
                                        </span>
                                    ) : null}
                                </div>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={
                                        action.isBusy ||
                                        x.staff_member_id ===
                                            absence.substitute_id
                                    }
                                    aria-label={`${x.name} einsetzen`}
                                    onClick={() =>
                                        void action
                                            .run(
                                                'PATCH',
                                                `org/absences/${absence.id}`,
                                                {
                                                    body: {
                                                        substitute_id:
                                                            x.staff_member_id,
                                                    },
                                                    etag: etagOf(absence),
                                                    done: `${x.name} eingesetzt`,
                                                },
                                            )
                                            .then((saved) =>
                                                saved
                                                    ? setIsOpen(false)
                                                    : undefined,
                                            )
                                    }
                                >
                                    {x.staff_member_id === absence.substitute_id
                                        ? 'Eingesetzt'
                                        : 'Einsetzen'}
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </Dialog>
        </>
    );
}

/** Tagesrapport: ein Tag mit den gehaltenen Lektionen (ST-J3). */
function ReportButton({ absence, name }: { absence: Absence; name: string }) {
    const start = (): { held_on: string; lessons: string } => {
        const now = today();

        return {
            held_on:
                now < absence.valid_from
                    ? absence.valid_from
                    : now > absence.valid_until
                      ? absence.valid_until
                      : now,
            lessons: '',
        };
    };
    const [data, setData] = useState(start);

    return (
        <FormDialog
            label="Rapport"
            ariaLabel={`Rapport zum Ausfall von ${name}`}
            title={`Rapport zum Ausfall von ${name}`}
            description="Gehaltene Lektionen eines Tages. 0 Lektionen löscht den Tag."
            variant="ghost"
            onOpen={() => setData(start())}
            save={(action) =>
                action.run('POST', `org/absences/${absence.id}/reports`, {
                    body: {
                        ...data,
                        lessons: data.lessons.replace(',', '.'),
                    },
                    etag: etagOf(absence),
                    done: 'Rapport gespeichert',
                })
            }
        >
            {({ errors }) => (
                <>
                    <Field label="Datum" error={errors.held_on} required>
                        <Input
                            type="date"
                            min={absence.valid_from}
                            max={absence.valid_until}
                            value={data.held_on}
                            onChange={(e) =>
                                setData({ ...data, held_on: e.target.value })
                            }
                        />
                    </Field>
                    <Field
                        label="Gehaltene Lektionen"
                        error={errors.lessons}
                        required
                    >
                        <Input
                            inputMode="decimal"
                            value={data.lessons}
                            onChange={(e) =>
                                setData({ ...data, lessons: e.target.value })
                            }
                        />
                    </Field>
                    {absence.reports.length > 0 ? (
                        <ul className="text-sm text-muted-foreground">
                            {absence.reports.map((x) => (
                                <li key={x.held_on}>
                                    {day(x.held_on)}: {num(x.lessons)} Lektionen
                                </li>
                            ))}
                        </ul>
                    ) : null}
                </>
            )}
        </FormDialog>
    );
}
