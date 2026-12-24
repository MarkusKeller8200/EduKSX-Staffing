import { Badge } from '@eduksx/ui';
import DataList from '@/components/data-list';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { day, num } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { Names, Row } from '@/types/shared';

type Change = Row & {
    class_id: string | null;
    change_type: string;
    reason: string;
    weekly_lessons: number;
    funding: string;
    staff_member_id: string | null;
    starts_on: string;
    status: string;
};

/** Mutationen während des Schuljahrs, z. B. Teamteaching oder Teilung (STF-F-18). */
export default function Changes({
    changes,
    people,
    classes,
}: {
    changes: Change[];
    people: Names;
    classes: Names;
}) {
    const spec = useForm('mid-year-changes');
    const status = (value: string): string =>
        labelOf(spec?.fields.status.options, value);

    return (
        <AppLayout
            title="Mutationen im Schuljahr"
            lead="Zusätzliche Lektionen, die erst nach Schulbeginn dazukommen, mit Begründung und Finanzierung."
            actions={
                <RecordButton
                    resource="mid-year-changes"
                    label="Mutation erfassen"
                    defaults={{ status: 'recorded', funding: 'design_pool' }}
                />
            }
        >
            <DataList
                label="Mutationen"
                rows={changes}
                empty="Keine Mutationen erfasst."
                columns={[
                    {
                        key: 'what',
                        title: 'Was',
                        sort: (row) => row.change_type,
                        render: (row) => (
                            <>
                                <span className="font-medium">
                                    {row.change_type}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {row.reason}
                                </span>
                            </>
                        ),
                    },
                    {
                        key: 'class',
                        title: 'Klasse',
                        sort: (row) => classes[row.class_id ?? ''] ?? '',
                        render: (row) => classes[row.class_id ?? ''] ?? '–',
                    },
                    {
                        key: 'person',
                        title: 'Übernimmt',
                        render: (row) =>
                            people[row.staff_member_id ?? ''] ?? 'noch offen',
                    },
                    {
                        key: 'lessons',
                        title: 'WL',
                        numeric: true,
                        render: (row) => num(row.weekly_lessons),
                    },
                    {
                        key: 'start',
                        title: 'Ab',
                        sort: (row) => row.starts_on,
                        render: (row) => day(row.starts_on),
                    },
                    {
                        key: 'funding',
                        title: 'Finanzierung',
                        wideOnly: true,
                        render: (row) =>
                            labelOf(spec?.fields.funding.options, row.funding),
                    },
                    {
                        key: 'status',
                        title: 'Stand',
                        sort: (row) => row.status,
                        render: (row) => (
                            <Badge
                                variant={
                                    row.status === 'approved'
                                        ? 'success'
                                        : row.status === 'rejected'
                                          ? 'destructive'
                                          : 'outline'
                                }
                            >
                                {status(row.status)}
                            </Badge>
                        ),
                    },
                ]}
                actions={
                    spec?.can_write
                        ? (row) => (
                              <>
                                  <RecordButton
                                      resource="mid-year-changes"
                                      record={row}
                                      ariaLabel={`${row.change_type} ändern`}
                                  />
                                  <DeleteRecordButton
                                      resource="mid-year-changes"
                                      record={row}
                                      name={row.change_type}
                                  />
                              </>
                          )
                        : undefined
                }
            />
        </AppLayout>
    );
}
