import { usePage } from '@inertiajs/react';
import { Badge } from '@eduksx/ui';
import DataList from '@/components/data-list';
import { ConfirmButton } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { etagOf } from '@/lib/api';
import { day, today } from '@/lib/format';
import type { PageProps, Row } from '@/types/shared';

type Deadline = Row & {
    due_on: string;
    title: string;
    responsible_role: string;
    law_reference: string | null;
    is_done: boolean;
};

/** Fristen der Planung (STF-F-22). */
export default function Deadlines({
    deadlines,
    is_sent_to_planner,
}: {
    deadlines: Deadline[];
    is_sent_to_planner: boolean;
}) {
    const { planning } = usePage<PageProps>().props;
    const canWrite = useForm('deadlines')?.can_write;
    const now = today();
    const rows = deadlines.toSorted((a, b) => a.due_on.localeCompare(b.due_on));

    return (
        <AppLayout
            title="Jahresablauf"
            lead={`Fristen der Planung für das Schuljahr ${planning?.school_year}.${is_sent_to_planner ? ' Sie erscheinen auch als Termine in EduKSX-Planner.' : ''}`}
            actions={
                <RecordButton
                    resource="deadlines"
                    label="Frist erfassen"
                    defaults={{
                        school_year_id: planning?.plan?.school_year_id,
                    }}
                    hidden={['school_year_id']}
                    extra={() => ({
                        school_year_id: planning?.plan?.school_year_id,
                    })}
                />
            }
        >
            <DataList
                label="Fristen"
                rows={rows}
                empty="Noch keine Fristen erfasst."
                columns={[
                    {
                        key: 'due_on',
                        title: 'Datum',
                        sort: (row) => row.due_on,
                        render: (row) => day(row.due_on),
                    },
                    {
                        key: 'title',
                        title: 'Was',
                        render: (row) => (
                            <span className="font-medium">{row.title}</span>
                        ),
                    },
                    {
                        key: 'role',
                        title: 'Zuständig',
                        sort: (row) => row.responsible_role,
                        render: (row) => row.responsible_role,
                    },
                    {
                        key: 'law',
                        title: 'Grundlage',
                        wideOnly: true,
                        render: (row) => row.law_reference ?? '–',
                    },
                    {
                        key: 'status',
                        title: 'Stand',
                        render: (row) =>
                            row.is_done ? (
                                <Badge variant="success">Erledigt</Badge>
                            ) : row.due_on < now ? (
                                <Badge variant="destructive">Überfällig</Badge>
                            ) : (
                                <Badge variant="outline">Offen</Badge>
                            ),
                    },
                ]}
                actions={
                    canWrite
                        ? (row) => (
                              <>
                                  <ConfirmButton
                                      label={
                                          row.is_done
                                              ? 'Wieder öffnen'
                                              : 'Erledigt'
                                      }
                                      ariaLabel={`${row.title}: ${row.is_done ? 'wieder öffnen' : 'erledigt'}`}
                                      variant="ghost"
                                      title={
                                          row.is_done
                                              ? `«${row.title}» wieder öffnen?`
                                              : `«${row.title}» ist erledigt?`
                                      }
                                      confirmLabel={
                                          row.is_done ? 'Öffnen' : 'Erledigt'
                                      }
                                      tone="default"
                                      run={(action) =>
                                          action.run(
                                              'PATCH',
                                              `org/deadlines/${row.id}`,
                                              {
                                                  body: {
                                                      is_done: !row.is_done,
                                                  },
                                                  etag: etagOf(row),
                                                  done: 'Gespeichert',
                                              },
                                          )
                                      }
                                  />
                                  <RecordButton
                                      resource="deadlines"
                                      record={row}
                                      hidden={['school_year_id']}
                                      ariaLabel={`${row.title} ändern`}
                                  />
                                  <DeleteRecordButton
                                      resource="deadlines"
                                      record={row}
                                      name={row.title}
                                  />
                              </>
                          )
                        : undefined
                }
            />
        </AppLayout>
    );
}
