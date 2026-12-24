import { Badge } from '@eduksx/ui';
import DataList from '@/components/data-list';
import { ConfirmButton } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import Balance from '@/components/tone';
import AppLayout from '@/layouts/app-layout';
import { names, num } from '@/lib/format';
import type { Names } from '@/types/shared';
import type { ClassInfo, ClassRecord } from '@/types/planning';

/** Klassen mit Grösse, Klassenlehrpersonen und Lektionen (STF-F-04, F-05). */
export default function Classes({
    classes,
    class_info,
    people,
}: {
    classes: ClassRecord[];
    class_info: Record<string, ClassInfo>;
    people: Names;
}) {
    const canWrite = useForm('classes')?.can_write;

    return (
        <AppLayout
            title="Klassen"
            lead="Eine neue Klasse erhält ihre Lektionen aus der Lektionentafel."
            actions={
                <RecordButton resource="classes" label="Klasse erfassen" />
            }
        >
            <DataList
                label="Klassen"
                rows={classes}
                empty="Noch keine Klassen erfasst."
                search={(row) =>
                    `${row.code} ${names(
                        row.teachers.map((x) => x.staff_member_id),
                        people,
                    )}`
                }
                columns={[
                    {
                        key: 'code',
                        title: 'Klasse',
                        sort: (row) => row.code,
                        render: (row) => (
                            <>
                                <span className="font-medium">{row.code}</span>
                                {row.previous_code ? (
                                    <span className="block text-xs text-muted-foreground">
                                        bisher {row.previous_code}
                                    </span>
                                ) : null}
                            </>
                        ),
                    },
                    {
                        key: 'grade',
                        title: 'Jahrgang',
                        numeric: true,
                        wideOnly: true,
                        sort: (row) => row.grade,
                        render: (row) =>
                            `${row.grade}${row.track ? ` ${row.track}` : ''}`,
                    },
                    {
                        key: 'students',
                        title: 'Schüler:innen',
                        numeric: true,
                        sort: (row) => row.student_count,
                        render: (row) => {
                            const { size } = class_info[row.id];

                            return (
                                <>
                                    {row.student_count}
                                    {size.maximum !== null
                                        ? ` / ${size.maximum}`
                                        : ''}
                                    {size.level !== 'ok' ? (
                                        <span className="block text-xs">
                                            <Badge variant="warning">
                                                Prüfen
                                            </Badge>{' '}
                                            {size.text}
                                        </span>
                                    ) : null}
                                </>
                            );
                        },
                    },
                    {
                        key: 'teachers',
                        title: 'Klassenlehrpersonen',
                        render: (row) =>
                            row.teachers.length === 0
                                ? '–'
                                : row.teachers
                                      .map(
                                          (x) =>
                                              `${people[x.staff_member_id]}${x.hours !== null ? ` (${num(x.hours)} h)` : ''}`,
                                      )
                                      .join(', '),
                    },
                    {
                        key: 'lessons',
                        title: 'WL Soll',
                        numeric: true,
                        render: (row) =>
                            num(class_info[row.id].lessons.teacher_target),
                    },
                    {
                        key: 'open',
                        title: 'Zugeteilt gegenüber Soll',
                        numeric: true,
                        sort: (row) => {
                            const { lessons } = class_info[row.id];

                            return (
                                lessons.teacher_allocated -
                                lessons.teacher_target
                            );
                        },
                        render: (row) => {
                            const { lessons } = class_info[row.id];

                            return (
                                <Balance
                                    value={
                                        lessons.teacher_allocated -
                                        lessons.teacher_target
                                    }
                                />
                            );
                        },
                    },
                ]}
                actions={
                    canWrite
                        ? (row) => (
                              <>
                                  <RecordButton
                                      resource="classes"
                                      record={row}
                                      ariaLabel={`Klasse ${row.code} ändern`}
                                  />
                                  <ConfirmButton
                                      label="Lektionen ergänzen"
                                      variant="ghost"
                                      ariaLabel={`Klasse ${row.code}: Lektionen ergänzen`}
                                      title={`Lektionen der Klasse ${row.code} ergänzen?`}
                                      description="Fächer der Lektionentafel, die der Klasse noch fehlen, werden als Einsätze angelegt. Bestehende bleiben."
                                      confirmLabel="Ergänzen"
                                      tone="default"
                                      run={(action) =>
                                          action.run(
                                              'POST',
                                              `org/classes/${row.id}/lessons`,
                                              { done: 'Lektionen ergänzt' },
                                          )
                                      }
                                  />
                                  <DeleteRecordButton
                                      resource="classes"
                                      record={row}
                                      name={`Klasse ${row.code}`}
                                      description="Die Klasse kommt mit ihren Einsätzen in den Papierkorb und lässt sich dort wiederherstellen."
                                  />
                              </>
                          )
                        : undefined
                }
            />
        </AppLayout>
    );
}
