import { Tabs } from '@eduksx/ui';
import DataList from '@/components/data-list';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { num } from '@/lib/format';
import type { Names, Row } from '@/types/shared';

type Table = Row & {
    school_year_id: string;
    code: string;
    name: string;
    fte: number;
    class_lessons: number;
    compulsory_lessons: string | null;
    municipal_lessons: number;
    remark: string | null;
    subjects: {
        subject_id: string;
        weekly_lessons: number;
        is_half_class: boolean;
    }[];
};

type Subject = Row & {
    code: string;
    name: string;
    sort_order: number;
    is_active: boolean;
};

/** Lektionentafeln je Schuljahr und Fächer (STF-F-03). */
export default function LessonTables({
    tables,
    subjects,
    years,
}: {
    tables: Table[];
    subjects: Subject[];
    years: Names;
}) {
    const canWrite = useForm('lesson-tables')?.can_write;
    const codes = Object.fromEntries(subjects.map((x) => [x.id, x.code]));

    return (
        <AppLayout
            title="Lektionentafeln und Fächer"
            lead="Neue Klassen erhalten ihre Lektionen aus der gewählten Tafel. Bestehende Klassen ändern sich nicht."
        >
            <Tabs
                label="Lektionentafeln und Fächer"
                tabs={[
                    {
                        id: 'tafeln',
                        title: 'Lektionentafeln',
                        content: (
                            <DataList
                                label="Lektionentafeln"
                                rows={tables.toSorted(
                                    (a, b) =>
                                        (
                                            years[b.school_year_id] ?? ''
                                        ).localeCompare(
                                            years[a.school_year_id] ?? '',
                                        ) || a.code.localeCompare(b.code, 'de'),
                                )}
                                empty="Noch keine Lektionentafeln."
                                toolbar={
                                    <span className="ml-auto">
                                        <RecordButton
                                            resource="lesson-tables"
                                            label="Lektionentafel erfassen"
                                        />
                                    </span>
                                }
                                columns={[
                                    {
                                        key: 'code',
                                        title: 'Tafel',
                                        sort: (row) => row.code,
                                        render: (row) => (
                                            <>
                                                <span className="font-medium">
                                                    {row.name}
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {row.code} ·{' '}
                                                    {years[row.school_year_id]}
                                                    {row.remark
                                                        ? ` · ${row.remark}`
                                                        : ''}
                                                </span>
                                            </>
                                        ),
                                    },
                                    {
                                        key: 'fte',
                                        title: 'VZE je Klasse',
                                        numeric: true,
                                        render: (row) => num(row.fte, 4),
                                    },
                                    {
                                        key: 'lessons',
                                        title: 'WL der Klasse',
                                        numeric: true,
                                        render: (row) =>
                                            row.compulsory_lessons ??
                                            num(row.class_lessons),
                                    },
                                    {
                                        key: 'subjects',
                                        title: 'Fächer (½ = Halbklassen)',
                                        render: (row) =>
                                            row.subjects
                                                .map(
                                                    (x) =>
                                                        `${codes[x.subject_id]} ${num(x.weekly_lessons)}${x.is_half_class ? ' (½)' : ''}`,
                                                )
                                                .join(', '),
                                    },
                                ]}
                                actions={
                                    canWrite
                                        ? (row) => (
                                              <>
                                                  <RecordButton
                                                      resource="lesson-tables"
                                                      record={row}
                                                      ariaLabel={`Lektionentafel ${row.code} ändern`}
                                                  />
                                                  <DeleteRecordButton
                                                      resource="lesson-tables"
                                                      record={row}
                                                      name={`Lektionentafel ${row.code}`}
                                                  />
                                              </>
                                          )
                                        : undefined
                                }
                            />
                        ),
                    },
                    {
                        id: 'faecher',
                        title: 'Fächer',
                        content: (
                            <DataList
                                label="Fächer"
                                rows={subjects.toSorted(
                                    (a, b) => a.sort_order - b.sort_order,
                                )}
                                empty="Noch keine Fächer."
                                toolbar={
                                    <span className="ml-auto">
                                        <RecordButton
                                            resource="subjects"
                                            label="Fach erfassen"
                                        />
                                    </span>
                                }
                                columns={[
                                    {
                                        key: 'code',
                                        title: 'Kürzel',
                                        sort: (row) => row.code,
                                        render: (row) => (
                                            <span className="font-medium">
                                                {row.code}
                                            </span>
                                        ),
                                    },
                                    {
                                        key: 'name',
                                        title: 'Fach',
                                        sort: (row) => row.name,
                                        render: (row) => row.name,
                                    },
                                    {
                                        key: 'active',
                                        title: 'In Auswahllisten',
                                        render: (row) =>
                                            row.is_active ? 'Ja' : 'Nein',
                                    },
                                ]}
                                actions={
                                    canWrite
                                        ? (row) => (
                                              <>
                                                  <RecordButton
                                                      resource="subjects"
                                                      record={row}
                                                      ariaLabel={`${row.name} ändern`}
                                                  />
                                                  <DeleteRecordButton
                                                      resource="subjects"
                                                      record={row}
                                                      name={row.name}
                                                  />
                                              </>
                                          )
                                        : undefined
                                }
                            />
                        ),
                    },
                ]}
            />
        </AppLayout>
    );
}
