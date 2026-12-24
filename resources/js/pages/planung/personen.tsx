import { Link } from '@inertiajs/react';
import { Badge, Checkbox } from '@eduksx/ui';
import { useState } from 'react';
import DataList from '@/components/data-list';
import PersonButton from '@/components/person-button';
import { DeleteRecordButton, useForm } from '@/components/record-form';
import ReleaseStatus from '@/components/release-status';
import Balance from '@/components/tone';
import AppLayout from '@/layouts/app-layout';
import { num, percent } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { Row } from '@/types/shared';
import type { Release, WorkloadSummary } from '@/types/planning';

type Member = Row & { staff_type: string; remark: string | null };

/** Personen mit Pensum Soll und Ist (STF-F-09, F-10). */
export default function Members({
    members,
    workloads,
    releases,
}: {
    members: Member[];
    workloads: WorkloadSummary[];
    releases: Record<string, Release>;
}) {
    const spec = useForm('staff-members');
    const [onlyFindings, setOnlyFindings] = useState(false);
    const byId = new Map(workloads.map((row) => [row.staff_member_id, row]));
    const rows = members
        .map((member) => ({
            ...member,
            workload: byId.get(member.id) as WorkloadSummary,
        }))
        .toSorted((a, b) =>
            a.workload.name.localeCompare(b.workload.name, 'de'),
        );

    return (
        <AppLayout
            title="Personen und Pensen"
            lead="Das Pensum entsteht aus Unterricht, Klassenlehrperson und zusätzlichen Aufgaben. Vereinbartes und geplantes Pensum stehen nebeneinander."
            actions={<PersonButton />}
        >
            <DataList
                label="Personen und Pensen"
                rows={
                    onlyFindings
                        ? rows.filter((row) => row.workload.findings.length > 0)
                        : rows
                }
                empty="Keine Personen."
                search={(row) =>
                    `${row.workload.name} ${row.workload.short_name ?? ''} ${labelOf(spec?.fields.staff_type.options, row.staff_type)}`
                }
                toolbar={
                    <Checkbox
                        label="Nur mit Hinweisen"
                        checked={onlyFindings}
                        onChange={(e) => setOnlyFindings(e.target.checked)}
                    />
                }
                columns={[
                    {
                        key: 'name',
                        title: 'Name',
                        sort: (row) => row.workload.name,
                        render: (row) => (
                            <>
                                <Link
                                    href={`/planung/personen/${row.id}`}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {row.workload.name}
                                </Link>
                                <span className="block text-xs text-muted-foreground">
                                    {labelOf(
                                        spec?.fields.staff_type.options,
                                        row.staff_type,
                                    )}
                                    {row.workload.short_name
                                        ? ` · ${row.workload.short_name}`
                                        : ''}
                                </span>
                            </>
                        ),
                    },
                    {
                        key: 'lessons',
                        title: 'WL',
                        numeric: true,
                        sort: (row) => row.workload.lessons,
                        render: (row) => num(row.workload.lessons),
                    },
                    {
                        key: 'total',
                        title: 'Pensum',
                        numeric: true,
                        sort: (row) => row.workload.total_percent,
                        render: (row) => percent(row.workload.total_percent),
                    },
                    {
                        key: 'agreed',
                        title: 'Vereinbart',
                        numeric: true,
                        sort: (row) => row.workload.agreed?.percent ?? -1,
                        render: (row) => percent(row.workload.agreed?.percent),
                    },
                    {
                        key: 'difference',
                        title: 'Ist gegenüber Soll',
                        numeric: true,
                        wideOnly: true,
                        sort: (row) =>
                            row.workload.agreed?.difference_hours ?? 0,
                        render: (row) =>
                            row.workload.agreed ? (
                                <Balance
                                    value={Math.round(
                                        row.workload.agreed.difference_hours,
                                    )}
                                    unit="h"
                                />
                            ) : (
                                '–'
                            ),
                    },
                    {
                        key: 'findings',
                        title: 'Hinweise',
                        sort: (row) => -row.workload.findings.length,
                        render: (row) =>
                            row.workload.findings.length > 0 ? (
                                <Badge
                                    variant="warning"
                                    title={row.workload.findings
                                        .map((x) => x.text)
                                        .join('\n')}
                                >
                                    {row.workload.findings.length} prüfen
                                </Badge>
                            ) : (
                                '✓'
                            ),
                    },
                    {
                        key: 'release',
                        title: 'Freigabe',
                        wideOnly: true,
                        render: (row) => (
                            <ReleaseStatus release={releases[row.id]} />
                        ),
                    },
                ]}
                actions={
                    spec?.can_write
                        ? (row) => (
                              <>
                                  <PersonButton
                                      record={row}
                                      name={row.workload.name}
                                  />
                                  <DeleteRecordButton
                                      resource="staff-members"
                                      record={row}
                                      name={row.workload.name}
                                      description="Die Person verlässt diese Planung und kommt in den Papierkorb. Solange ihr noch Lektionen oder Aufgaben zugeteilt sind, geht das nicht."
                                  />
                              </>
                          )
                        : undefined
                }
            />
        </AppLayout>
    );
}
