import {
    MeterBar,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { EmptyRow, Panel, Section } from '@/components/kit';
import { num, percent, UNITS } from '@/lib/format';
import type { Workload } from '@/types/planning';

const AREAS: Record<string, string> = {
    school: 'Schule',
    collaboration: 'Zusammenarbeit',
    training: 'Weiterbildung',
    flex: 'Flex',
};

/** Zusammensetzung eines Pensums: Einsätze, Klassenlehrperson, Aufgaben und Bereiche des Berufsauftrags. */
export default function WorkloadView({ workload }: { workload: Workload }) {
    const rows = [
        ...workload.assignments.map((x) => ({
            id: x.id,
            title: x.title,
            amount: `${num(x.amount)} ${UNITS[x.unit]}`,
            detail: `${num(x.lessons)} Jahreslektionen × ${num(x.factor)} h`,
            hours: x.hours,
        })),
        ...workload.class_teacher.map((x) => ({
            id: `class-${x.class_id}`,
            title: `Klassenlehrperson ${x.code}`,
            amount: '',
            detail: x.is_shared ? 'geteilt' : '',
            hours: x.hours,
        })),
        ...workload.positions.map((x) => ({
            id: x.id,
            title: x.title,
            amount: `${num(x.amount)} ${UNITS[x.unit]}`,
            detail: percent(x.percent),
            hours: x.hours,
        })),
    ];

    return (
        <>
            <Section title="Unterricht und Anstellungen">
                <Panel>
                    <Table scrollLabel="Unterricht und Anstellungen">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Einsatz</TableHead>
                                <TableHead numeric>Menge</TableHead>
                                <TableHead>Rechnung</TableHead>
                                <TableHead numeric>Stunden</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {rows.length === 0 ? (
                                <EmptyRow columns={4}>
                                    Noch nichts zugeteilt.
                                </EmptyRow>
                            ) : (
                                rows.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell>{row.title}</TableCell>
                                        <TableCell numeric>
                                            {row.amount}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {row.detail}
                                        </TableCell>
                                        <TableCell numeric>
                                            {num(row.hours, 1)}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </Panel>
            </Section>
            <Section
                title="Berufsauftrag"
                description={`Zeit für Schule, Zusammenarbeit und Weiterbildung. Noch nicht zugewiesen: ${num(workload.reserve_hours, 1)} h.`}
            >
                <div className="grid gap-4 md:grid-cols-3">
                    {Object.entries(workload.areas).map(([key, area]) => (
                        <MeterBar
                            key={key}
                            label={AREAS[key]}
                            value={Math.round(area.planned)}
                            max={Math.max(1, Math.round(area.target))}
                            unit="h"
                            warnAt={Math.max(1, Math.round(area.target)) + 1}
                        />
                    ))}
                </div>
                {workload.duties.length > 0 ? (
                    <Panel>
                        <Table scrollLabel="Aufgaben im Berufsauftrag">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Aufgabe</TableHead>
                                    <TableHead>Bereich</TableHead>
                                    <TableHead>Art</TableHead>
                                    <TableHead numeric>Stunden</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {workload.duties.map((duty) => (
                                    <TableRow key={duty.id}>
                                        <TableCell>{duty.name}</TableCell>
                                        <TableCell>
                                            {AREAS[duty.area]}
                                        </TableCell>
                                        <TableCell>
                                            {duty.is_compensated
                                                ? 'separat entschädigt'
                                                : duty.funding_type ===
                                                    'allowance'
                                                  ? 'aus Pauschale'
                                                  : 'zusätzlich'}
                                        </TableCell>
                                        <TableCell numeric>
                                            {num(duty.hours, 1)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Panel>
                ) : null}
            </Section>
        </>
    );
}
