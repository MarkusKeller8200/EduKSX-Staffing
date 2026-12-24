import { usePage } from '@inertiajs/react';
import {
    Button,
    buttonClasses,
    Field,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    ToggleGroup,
} from '@eduksx/ui';
import { useState } from 'react';
import { EmptyRow, Panel } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';
import { day, num, percent, signed, today } from '@/lib/format';
import type { Choice, PageProps } from '@/types/shared';

type Person = {
    id: string;
    name: string;
    short_name: string | null;
    staff_type: string;
    lessons: number;
    workload_percent: number;
    other_percent: number;
    total_percent: number;
    agreed_percent: number | null;
    status: string | null;
};

type Props = { people: Person[]; staffTypes: Choice[] };

const STATUS: Record<string, string> = {
    released: 'freigegeben',
    employed: 'angestellt',
};

/** Listen zum Drucken oder als PDF (ST-G2): Pensenübersicht und Präsenzliste. */
export default function Lists({ people, staffTypes }: Props) {
    const { planning } = usePage<PageProps>().props;
    const [view, setView] = useState<'workloads' | 'attendance'>('workloads');
    const [type, setType] = useState('');
    const [occasion, setOccasion] = useState('');
    const [date, setDate] = useState(today());
    const rows = people.filter(
        ({ staff_type }) => type === '' || staff_type === type,
    );
    const isWorkload = view === 'workloads';
    const typeLabel = staffTypes.find(({ value }) => value === type)?.label;

    return (
        <AppLayout
            title={isWorkload ? 'Pensenübersicht' : 'Präsenzliste'}
            lead={[
                planning?.school,
                planning?.school_year,
                isWorkload ? null : occasion.trim() || null,
                isWorkload ? `Stand ${day(today())}` : day(date),
                typeLabel,
            ]
                .filter(Boolean)
                .join(' · ')}
            actions={
                <>
                    <a
                        href="/planung/export"
                        data-print="hide"
                        className={buttonClasses({ variant: 'outline' })}
                    >
                        Als Excel
                    </a>
                    <Button onClick={() => window.print()}>
                        Drucken oder als PDF
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-4 print:hidden">
                <ToggleGroup
                    label="Liste"
                    value={view}
                    onChange={setView}
                    options={[
                        { value: 'workloads', label: 'Pensenübersicht' },
                        { value: 'attendance', label: 'Präsenzliste' },
                    ]}
                />
                <div className="flex flex-wrap gap-4">
                    <Field label="Personalart">
                        <NativeSelect
                            value={type}
                            onChange={(e) => setType(e.target.value)}
                        >
                            <option value="">Alle</option>
                            {staffTypes.map(({ value, label }) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    {isWorkload ? null : (
                        <>
                            <Field label="Anlass">
                                <Input
                                    maxLength={80}
                                    value={occasion}
                                    onChange={(e) =>
                                        setOccasion(e.target.value)
                                    }
                                />
                            </Field>
                            <Field label="Datum">
                                <Input
                                    type="date"
                                    value={date}
                                    onChange={(e) => setDate(e.target.value)}
                                />
                            </Field>
                        </>
                    )}
                </div>
            </div>
            <Panel>
                {isWorkload ? (
                    <Workloads rows={rows} />
                ) : (
                    <Attendance rows={rows} />
                )}
            </Panel>
        </AppLayout>
    );
}

function Workloads({ rows }: { rows: Person[] }) {
    const sum = (
        key: 'lessons' | 'workload_percent' | 'other_percent' | 'total_percent',
    ) => rows.reduce((total, row) => total + row[key], 0);

    return (
        <Table scrollLabel="Pensenübersicht">
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead numeric>Lektionen</TableHead>
                    <TableHead numeric>Pensum</TableHead>
                    <TableHead numeric>Weitere</TableHead>
                    <TableHead numeric>Total</TableHead>
                    <TableHead numeric>Vereinbart</TableHead>
                    <TableHead numeric>Abweichung</TableHead>
                    <TableHead>Stand</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.length === 0 ? (
                    <EmptyRow columns={8}>Keine Personen.</EmptyRow>
                ) : (
                    <>
                        {rows.map((row) => (
                            <TableRow key={row.id}>
                                <TableHead scope="row">{row.name}</TableHead>
                                <TableCell numeric>
                                    {num(row.lessons)}
                                </TableCell>
                                <TableCell numeric>
                                    {percent(row.workload_percent)}
                                </TableCell>
                                <TableCell numeric>
                                    {percent(row.other_percent)}
                                </TableCell>
                                <TableCell numeric>
                                    {percent(row.total_percent)}
                                </TableCell>
                                <TableCell numeric>
                                    {percent(row.agreed_percent)}
                                </TableCell>
                                <TableCell numeric>
                                    {row.agreed_percent === null
                                        ? '–'
                                        : signed(
                                              row.total_percent -
                                                  row.agreed_percent,
                                              1,
                                          )}
                                </TableCell>
                                <TableCell>
                                    {STATUS[row.status ?? ''] ??
                                        'nicht freigegeben'}
                                </TableCell>
                            </TableRow>
                        ))}
                        <TableRow className="font-semibold">
                            <TableHead scope="row">
                                Total ({rows.length})
                            </TableHead>
                            <TableCell numeric>{num(sum('lessons'))}</TableCell>
                            <TableCell numeric>
                                {percent(sum('workload_percent'))}
                            </TableCell>
                            <TableCell numeric>
                                {percent(sum('other_percent'))}
                            </TableCell>
                            <TableCell numeric>
                                {percent(sum('total_percent'))}
                            </TableCell>
                            <TableCell colSpan={3} />
                        </TableRow>
                    </>
                )}
            </TableBody>
        </Table>
    );
}

function Attendance({ rows }: { rows: Person[] }) {
    return (
        <Table scrollLabel="Präsenzliste">
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Kürzel</TableHead>
                    <TableHead className="w-1/2">Unterschrift</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.length === 0 ? (
                    <EmptyRow columns={3}>Keine Personen.</EmptyRow>
                ) : (
                    rows.map((row) => (
                        <TableRow key={row.id} className="h-12">
                            <TableHead scope="row">{row.name}</TableHead>
                            <TableCell>{row.short_name}</TableCell>
                            <TableCell />
                        </TableRow>
                    ))
                )}
            </TableBody>
        </Table>
    );
}
