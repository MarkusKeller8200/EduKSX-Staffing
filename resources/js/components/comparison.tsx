import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { num, percent } from '@/lib/format';
import type { Release } from '@/types/planning';

/** Freigegebener und heutiger Stand nebeneinander (STF-F-14, ST-F4). */
export default function Comparison({
    comparison,
}: {
    comparison: Release['comparison'];
}) {
    const { released, current, added, removed } = comparison;
    const rows: [string, string, string][] = [
        ['Wochenlektionen', num(released.lessons), num(current.lessons)],
        ['Stunden', num(released.hours, 0), num(current.hours, 0)],
        [
            'Pensum',
            percent(released.workload_percent),
            percent(current.workload_percent),
        ],
    ];

    return (
        <div className="flex flex-col gap-3">
            <Table scrollLabel="Vergleich mit der Freigabe">
                <TableHeader>
                    <TableRow>
                        <TableHead>
                            <span className="sr-only">Grösse</span>
                        </TableHead>
                        <TableHead numeric>Freigegeben</TableHead>
                        <TableHead numeric>Heute</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map(([label, before, after]) => (
                        <TableRow key={label}>
                            <TableHead scope="row">{label}</TableHead>
                            <TableCell numeric>{before}</TableCell>
                            <TableCell
                                numeric
                                className={
                                    before !== after
                                        ? 'font-semibold'
                                        : undefined
                                }
                            >
                                {after}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <Changes title="Neu dazugekommen" items={added} />
            <Changes title="Weggefallen" items={removed} />
        </div>
    );
}

function Changes({ title, items }: { title: string; items: string[] }) {
    return items.length === 0 ? null : (
        <div>
            <h3 className="text-sm font-medium">{title}</h3>
            <ul className="list-disc pl-5 text-sm">
                {items.map((item) => (
                    <li key={item}>{item}</li>
                ))}
            </ul>
        </div>
    );
}
