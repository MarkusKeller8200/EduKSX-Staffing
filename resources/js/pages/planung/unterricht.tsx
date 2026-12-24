import { usePage } from '@inertiajs/react';
import { buttonClasses, Checkbox, Tabs } from '@eduksx/ui';
import { useState } from 'react';
import DataList from '@/components/data-list';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import type { Visible } from '@/components/record-form';
import Balance from '@/components/tone';
import AppLayout from '@/layouts/app-layout';
import { num, UNITS } from '@/lib/format';
import type { Names, PageProps, Row } from '@/types/shared';

type Assignment = Row & {
    assignment_group: string;
    category: string | null;
    unit: string;
    is_first_semester: boolean;
    is_second_semester: boolean;
    is_half_class: boolean;
    hours_factor: number | null;
    resource_id: string;
    remark: string | null;
    allocations: { staff_member_id: string; amount: number }[];
};

type Info = {
    title: string;
    target: number;
    allocated: number;
    open: number;
    hours: number;
};

const GROUPS = [
    { id: 'class_lesson', title: 'Klassenlektionen', unit: 'weekly_lessons' },
    { id: 'other_lesson', title: 'Weitere Lektionen', unit: 'weekly_lessons' },
    { id: 'special_needs', title: 'Sonderpädagogik', unit: 'weekly_lessons' },
    { id: 'position', title: 'Anstellungen', unit: 'percent' },
] as const;

/** Lektionen brauchen WL und Semester, Anstellungen eine Menge in % oder WStd. */
const visible: Visible = (name, values) => {
    const isPosition = values.assignment_group === 'position';
    switch (name) {
        case 'class_id':
        case 'subject_id':
        case 'student_lessons':
        case 'is_half_class':
        case 'hours_factor':
        case 'is_additional':
            return !isPosition;
        case 'name':
        case 'category':
            return values.assignment_group !== 'class_lesson';
        default:
            return true;
    }
};

/** Einsätze in vier Gruppen mit Zuteilung an mehrere Personen (STF-F-06, F-07). */
export default function Lessons({
    assignments,
    assignment_info,
    people,
    resources,
}: {
    assignments: Assignment[];
    assignment_info: Record<string, Info>;
    people: Names;
    resources: Names;
}) {
    const { url } = usePage<PageProps>();
    const canWrite = useForm('assignments')?.can_write;
    const [onlyOpen, setOnlyOpen] = useState(url.includes('offen=1'));
    const isOpen = (row: Assignment): boolean =>
        Math.abs(assignment_info[row.id].open) > 0.005;

    return (
        <AppLayout
            title="Unterricht und Einsätze"
            lead="Jeder Einsatz ist ein Gefäss: Lektionen oder ein Pensum, das an eine oder mehrere Personen geht."
            actions={
                <a
                    href="/planung/export"
                    download
                    className={buttonClasses({ variant: 'outline' })}
                >
                    Als Excel exportieren
                </a>
            }
        >
            <Tabs
                label="Gruppen der Einsätze"
                tabs={GROUPS.map((group) => {
                    const rows = assignments.filter(
                        (row) => row.assignment_group === group.id,
                    );
                    const open = rows.filter(isOpen).length;

                    return {
                        id: group.id,
                        title: `${group.title} (${rows.length}${open > 0 ? `, ${open} offen` : ''})`,
                        content: (
                            <DataList
                                label={group.title}
                                rows={onlyOpen ? rows.filter(isOpen) : rows}
                                empty={
                                    onlyOpen
                                        ? 'Alles zugeteilt.'
                                        : 'Noch keine Einsätze.'
                                }
                                search={(row) =>
                                    `${assignment_info[row.id].title} ${row.category ?? ''} ${row.allocations.map((x) => people[x.staff_member_id]).join(' ')}`
                                }
                                toolbar={
                                    <>
                                        <Checkbox
                                            label="Nur mit Abweichung"
                                            checked={onlyOpen}
                                            onChange={(e) =>
                                                setOnlyOpen(e.target.checked)
                                            }
                                        />
                                        <span className="ml-auto">
                                            <RecordButton
                                                resource="assignments"
                                                label="Einsatz erfassen"
                                                title={`${group.title}: Einsatz erfassen`}
                                                defaults={{
                                                    assignment_group: group.id,
                                                    unit: group.unit,
                                                }}
                                                hidden={['assignment_group']}
                                                extra={() => ({
                                                    assignment_group: group.id,
                                                })}
                                                visible={(name) =>
                                                    visible(name, {
                                                        assignment_group:
                                                            group.id,
                                                    })
                                                }
                                            />
                                        </span>
                                    </>
                                }
                                columns={[
                                    {
                                        key: 'title',
                                        title: 'Einsatz',
                                        sort: (row) =>
                                            assignment_info[row.id].title,
                                        render: (row) => (
                                            <>
                                                <span className="font-medium">
                                                    {
                                                        assignment_info[row.id]
                                                            .title
                                                    }
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {[
                                                        row.category,
                                                        row.is_half_class &&
                                                            'Halbklassen',
                                                        !row.is_second_semester &&
                                                            'nur 1. Semester',
                                                        !row.is_first_semester &&
                                                            'nur 2. Semester',
                                                        row.hours_factor !==
                                                            null &&
                                                            `Faktor ${num(row.hours_factor)}`,
                                                        row.remark,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </>
                                        ),
                                    },
                                    {
                                        key: 'people',
                                        title: 'Zugeteilt an',
                                        render: (row) =>
                                            row.allocations.length === 0 ? (
                                                <span className="text-muted-foreground">
                                                    noch niemand
                                                </span>
                                            ) : (
                                                row.allocations
                                                    .map(
                                                        (x) =>
                                                            `${people[x.staff_member_id]} (${num(x.amount)})`,
                                                    )
                                                    .join(', ')
                                            ),
                                    },
                                    {
                                        key: 'target',
                                        title: 'Soll',
                                        numeric: true,
                                        sort: (row) =>
                                            assignment_info[row.id].target,
                                        render: (row) =>
                                            `${num(assignment_info[row.id].target)} ${UNITS[row.unit]}`,
                                    },
                                    {
                                        key: 'open',
                                        title: 'Zugeteilt gegenüber Soll',
                                        numeric: true,
                                        sort: (row) =>
                                            -assignment_info[row.id].open,
                                        render: (row) => (
                                            <Balance
                                                value={
                                                    -assignment_info[row.id]
                                                        .open
                                                }
                                            />
                                        ),
                                    },
                                    {
                                        key: 'resource',
                                        title: 'Ressource',
                                        wideOnly: true,
                                        sort: (row) =>
                                            resources[row.resource_id] ?? '',
                                        render: (row) =>
                                            resources[row.resource_id] ?? '–',
                                    },
                                ]}
                                actions={
                                    canWrite
                                        ? (row) => (
                                              <>
                                                  <RecordButton
                                                      resource="assignments"
                                                      record={row}
                                                      fields={['allocations']}
                                                      label="Zuteilen"
                                                      title={`${assignment_info[row.id].title} zuteilen`}
                                                      description={`Soll: ${num(assignment_info[row.id].target)} ${UNITS[row.unit]}`}
                                                      ariaLabel={`${assignment_info[row.id].title} zuteilen`}
                                                      done="Zugeteilt"
                                                  />
                                                  <RecordButton
                                                      resource="assignments"
                                                      record={row}
                                                      visible={visible}
                                                      ariaLabel={`${assignment_info[row.id].title} ändern`}
                                                  />
                                                  <DeleteRecordButton
                                                      resource="assignments"
                                                      record={row}
                                                      name={
                                                          assignment_info[
                                                              row.id
                                                          ].title
                                                      }
                                                  />
                                              </>
                                          )
                                        : undefined
                                }
                            />
                        ),
                    };
                })}
            />
        </AppLayout>
    );
}
