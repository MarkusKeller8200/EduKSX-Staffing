import { usePage } from '@inertiajs/react';
import { Badge } from '@eduksx/ui';
import DataList from '@/components/data-list';
import { ConfirmButton, Figures, Section } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { etagOf } from '@/lib/api';
import { num, percent, UNITS, WEEKDAYS } from '@/lib/format';
import type { PageProps, PlanRecord, Row } from '@/types/shared';

type Offering = Row & {
    name: string;
    weekday: number;
    starts_at_time: string;
    ends_at_time: string;
    child_count: number;
};

type Props = {
    offerings: Offering[];
    care: {
        offerings: Record<
            string,
            { staff: number; duration_hours: number; annual_hours: number }
        >;
        target_hours: number;
        target_percent: number;
        planned_percent: number;
    };
    staff: { name: string; title: string; amount: number; unit: string }[];
    ratio: Record<string, number>;
};

/** Angebote mit Bedarf nach Betreuungsschlüssel und Mindestbesetzung (STF-F-21, ST-K). */
export default function Care({ offerings, care, staff, ratio }: Props) {
    const { auth, planning } = usePage<PageProps>().props;
    const plan = planning?.plan as PlanRecord;
    const canWrite = useForm('care-offerings')?.can_write;
    const rows = offerings.toSorted(
        (a, b) =>
            a.weekday - b.weekday ||
            a.starts_at_time.localeCompare(b.starts_at_time),
    );

    return (
        <AppLayout
            title="Tagesstrukturen"
            lead={`Eine Betreuungsperson auf ${num(ratio.care_ratio)} Kinder, mindestens ${num(ratio.care_minimum_staff)} Personen je Angebot, ${num(ratio.school_weeks)} Schulwochen.`}
            actions={
                <>
                    {auth?.can['care.write'] ? (
                        <ConfirmButton
                            label={
                                plan.is_care_released
                                    ? 'Freigabe aufheben'
                                    : 'Planung freigeben'
                            }
                            variant="outline"
                            size="default"
                            title={
                                plan.is_care_released
                                    ? 'Freigabe aufheben?'
                                    : 'Planung der Tagesstrukturen freigeben?'
                            }
                            description={
                                plan.is_care_released
                                    ? undefined
                                    : 'Schulleitung und Schulverwaltung sehen, dass die Angebote feststehen.'
                            }
                            confirmLabel={
                                plan.is_care_released ? 'Aufheben' : 'Freigeben'
                            }
                            tone="default"
                            run={(action) =>
                                action.run(
                                    'POST',
                                    `org/staffing-plans/${plan.id}/care-release`,
                                    {
                                        body: {
                                            is_care_released:
                                                !plan.is_care_released,
                                        },
                                        etag: etagOf(plan),
                                        done: 'Gespeichert',
                                    },
                                )
                            }
                        />
                    ) : null}
                    <RecordButton
                        resource="care-offerings"
                        label="Angebot erfassen"
                    />
                </>
            }
        >
            <p>
                {plan.is_care_released ? (
                    <Badge variant="success">Freigegeben</Badge>
                ) : (
                    <Badge variant="outline">Noch nicht freigegeben</Badge>
                )}
            </p>
            <Figures
                items={[
                    {
                        label: 'Bedarf im Jahr',
                        value: `${num(care.target_hours, 0)} h`,
                    },
                    {
                        label: 'Bedarf in Stellenprozent',
                        value: percent(care.target_percent),
                    },
                    {
                        label: 'Zugeteilt',
                        value: percent(care.planned_percent),
                        hint: `bei ${num(ratio.care_annual_hours)} Stunden im Jahr`,
                    },
                    {
                        label: 'Noch zu besetzen',
                        value: percent(
                            Math.max(
                                0,
                                care.target_percent - care.planned_percent,
                            ),
                        ),
                    },
                ]}
            />
            <DataList
                label="Angebote"
                rows={rows}
                empty="Noch keine Angebote erfasst."
                columns={[
                    {
                        key: 'day',
                        title: 'Tag',
                        sort: (row) => row.weekday,
                        render: (row) => WEEKDAYS[row.weekday - 1],
                    },
                    {
                        key: 'name',
                        title: 'Angebot',
                        sort: (row) => row.name,
                        render: (row) => (
                            <span className="font-medium">{row.name}</span>
                        ),
                    },
                    {
                        key: 'time',
                        title: 'Zeit',
                        render: (row) =>
                            `${row.starts_at_time} bis ${row.ends_at_time}`,
                    },
                    {
                        key: 'children',
                        title: 'Kinder',
                        numeric: true,
                        sort: (row) => row.child_count,
                        render: (row) => row.child_count,
                    },
                    {
                        key: 'staff',
                        title: 'Personen',
                        numeric: true,
                        render: (row) => care.offerings[row.id].staff,
                    },
                    {
                        key: 'hours',
                        title: 'Stunden im Jahr',
                        numeric: true,
                        render: (row) =>
                            num(care.offerings[row.id].annual_hours, 0),
                    },
                ]}
                actions={
                    canWrite
                        ? (row) => (
                              <>
                                  <RecordButton
                                      resource="care-offerings"
                                      record={row}
                                      ariaLabel={`${row.name} am ${WEEKDAYS[row.weekday - 1]} ändern`}
                                  />
                                  <DeleteRecordButton
                                      resource="care-offerings"
                                      record={row}
                                      name={`${row.name} am ${WEEKDAYS[row.weekday - 1]}`}
                                  />
                              </>
                          )
                        : undefined
                }
            />
            <Section
                title="Zugeteilte Personen"
                description="Die Schulleitung teilt Personen unter «Unterricht und Einsätze» zu."
            >
                {staff.length === 0 ? (
                    <p className="text-muted-foreground">
                        Noch niemand zugeteilt.
                    </p>
                ) : (
                    <ul>
                        {staff.map((x) => (
                            <li key={`${x.name}-${x.title}`}>
                                {x.name}: {x.title}, {num(x.amount)}{' '}
                                {UNITS[x.unit]}
                            </li>
                        ))}
                    </ul>
                )}
            </Section>
        </AppLayout>
    );
}
