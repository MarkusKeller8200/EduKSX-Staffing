import {
    cn,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { EmptyRow, Panel } from '@/components/kit';
import Balance from '@/components/tone';
import AppLayout from '@/layouts/app-layout';
import { num } from '@/lib/format';
import type { ClassInfo } from '@/types/planning';

type Cell = {
    target: number;
    allocated: number;
    people: {
        staff_member_id: string;
        short_name: string;
        name: string;
        amount: number;
        class_teacher: 'own' | 'other' | null;
    }[];
};

type Props = {
    matrix: {
        subjects: { id: string; code: string; name: string }[];
        rows: {
            class_id: string;
            code: string;
            cells: Record<string, Cell>;
            lessons: ClassInfo['lessons'];
        }[];
    };
};

/** Matrix Klasse, Fach, Lehrperson (STF-F-08, ST-P8). */
export default function Matrix({ matrix }: Props) {
    return (
        <AppLayout
            title="Klasse, Fach, Lehrperson"
            lead="Wer unterrichtet was? Klassenlehrpersonen der Klasse sind fett und tragen ein ★, Klassenlehrpersonen einer anderen Klasse ein ☆."
        >
            <Panel>
                <Table scrollLabel="Klasse, Fach, Lehrperson">
                    <TableHeader>
                        <TableRow>
                            <TableHead className="sticky left-0 bg-card">
                                Klasse
                            </TableHead>
                            {matrix.subjects.map((subject) => (
                                <TableHead key={subject.id}>
                                    <abbr
                                        title={subject.name}
                                        className="no-underline"
                                    >
                                        {subject.code}
                                    </abbr>
                                </TableHead>
                            ))}
                            <TableHead numeric>Soll</TableHead>
                            <TableHead numeric>Abweichung</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {matrix.rows.length === 0 ? (
                            <EmptyRow columns={matrix.subjects.length + 3}>
                                Noch keine Klassen erfasst.
                            </EmptyRow>
                        ) : (
                            matrix.rows.map((row) => (
                                <TableRow key={row.class_id}>
                                    <TableHead
                                        scope="row"
                                        className="sticky left-0 bg-card"
                                    >
                                        {row.code}
                                    </TableHead>
                                    {matrix.subjects.map((subject) => (
                                        <TableCell
                                            key={subject.id}
                                            className="align-top"
                                        >
                                            <SubjectCell
                                                cell={row.cells[subject.id]}
                                            />
                                        </TableCell>
                                    ))}
                                    <TableCell numeric>
                                        {num(row.lessons.teacher_target)}
                                    </TableCell>
                                    <TableCell numeric>
                                        <Balance
                                            value={
                                                row.lessons.teacher_allocated -
                                                row.lessons.teacher_target
                                            }
                                        />
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </Panel>
        </AppLayout>
    );
}

function SubjectCell({ cell }: { cell?: Cell }) {
    if (!cell) {
        return null;
    }
    const open = cell.target - cell.allocated;

    return (
        <ul className="text-sm">
            {cell.people.map((person) => (
                <li
                    key={person.staff_member_id}
                    title={person.name}
                    className={cn(
                        'whitespace-nowrap',
                        person.class_teacher === 'own' && 'font-semibold',
                    )}
                >
                    {person.short_name}
                    {person.class_teacher === 'own'
                        ? ' ★'
                        : person.class_teacher === 'other'
                          ? ' ☆'
                          : ''}{' '}
                    <span className="text-muted-foreground tabular-nums">
                        {num(person.amount)}
                    </span>
                </li>
            ))}
            {Math.abs(open) > 0.005 ? (
                <li className="whitespace-nowrap text-destructive-foreground">
                    {num(open)} offen
                </li>
            ) : null}
        </ul>
    );
}
