import { usePage } from '@inertiajs/react';
import { Alert, Badge, ToggleGroup } from '@eduksx/ui';
import { useState } from 'react';
import DataList from '@/components/data-list';
import type { Column } from '@/components/data-list';
import { DeleteRecordButton, RecordButton } from '@/components/record-form';
import Balance from '@/components/tone';
import AppLayout from '@/layouts/app-layout';
import { num, UNITS } from '@/lib/format';
import type { Names, PageProps, Row } from '@/types/shared';
import type { ResourceUsage } from '@/types/planning';
import { BudgetLock } from './stellenplan';

type View = 'planung' | 'freigegeben' | 'vergleich';
type Line = ResourceUsage & { id: string };

/** Budget, Bedarf, Verplant und Saldo je Ressource (STF-F-12) in den Sichten Schulleitung, Schulverwaltung, Vergleich. */
export default function Resources({
    resources,
    usage,
    people,
}: {
    resources: Row[];
    usage: ResourceUsage[];
    people: Names;
}) {
    const { auth, planning } = usePage<PageProps>().props;
    const [view, setView] = useState<View>(
        auth?.can['releases.employ'] ? 'freigegeben' : 'planung',
    );
    const plan = planning?.plan;
    const isLocked =
        plan?.is_budget_locked === true && !auth?.can['parameters.write'];
    const byId = new Map(resources.map((row) => [row.id, row]));
    const unit = (value: number, row: Line): string =>
        `${num(value)} ${UNITS[row.unit]}`;
    const planned: Column<Line>[] = [
        {
            key: 'required',
            title: 'Bedarf',
            numeric: true,
            render: (row) => unit(row.required, row),
        },
        {
            key: 'planned',
            title: 'Verplant',
            numeric: true,
            render: (row) => unit(row.planned, row),
        },
        {
            key: 'balance',
            title: 'Saldo',
            numeric: true,
            sort: (row) => row.balance,
            render: (row) => <Balance value={row.balance} />,
        },
    ];
    const released: Column<Line>[] = [
        {
            key: 'released',
            title: 'Freigegeben',
            numeric: true,
            render: (row) => unit(row.released, row),
        },
        {
            key: 'released_balance',
            title: 'Saldo Freigaben',
            numeric: true,
            sort: (row) => row.released_balance,
            render: (row) => <Balance value={row.released_balance} />,
        },
    ];

    return (
        <AppLayout
            title="Ressourcen"
            lead="Berechnete Budgets folgen aus dem Stellenplan, die übrigen gibt die Schule ein."
            actions={
                isLocked ? null : (
                    <RecordButton
                        resource="resources"
                        label="Ressource erfassen"
                        hidden={['sort_order']}
                    />
                )
            }
        >
            {isLocked ? (
                <Alert>
                    Das Budget ist durch die Schulverwaltung gesperrt.
                </Alert>
            ) : null}
            <DataList
                label="Ressourcen"
                rows={usage.map((row) => ({ ...row, id: row.resource_id }))}
                empty="Keine Ressourcen."
                toolbar={
                    <ToggleGroup
                        label="Sicht"
                        value={view}
                        onChange={(value: string) => setView(value as View)}
                        options={[
                            { value: 'planung', label: 'Planung' },
                            { value: 'freigegeben', label: 'Freigegeben' },
                            { value: 'vergleich', label: 'Vergleich' },
                        ]}
                    />
                }
                columns={[
                    {
                        key: 'name',
                        title: 'Ressource',
                        sort: (row) => row.name,
                        render: (row) => (
                            <>
                                <span className="font-medium">{row.name}</span>{' '}
                                {row.is_calculated ? (
                                    <Badge variant="secondary">berechnet</Badge>
                                ) : null}
                                <span className="block text-xs text-muted-foreground">
                                    {row.is_cantonal ? 'kantonal' : 'kommunal'}
                                </span>
                                {row.items.length > 0 ? (
                                    <details className="text-xs">
                                        <summary className="cursor-pointer">
                                            {row.items.length} Posten
                                        </summary>
                                        <ul>
                                            {row.items.map((item) => (
                                                <li key={item.staff_member_id}>
                                                    {
                                                        people[
                                                            item.staff_member_id
                                                        ]
                                                    }
                                                    : {unit(item.amount, row)}
                                                </li>
                                            ))}
                                        </ul>
                                    </details>
                                ) : null}
                            </>
                        ),
                    },
                    {
                        key: 'budget',
                        title: 'Budget',
                        numeric: true,
                        render: (row) => (
                            <>
                                {unit(row.budget, row)}
                                <span className="block text-xs text-muted-foreground">
                                    {num(row.budget_fte)} VZE
                                </span>
                            </>
                        ),
                    },
                    ...(view === 'freigegeben' ? [] : planned),
                    ...(view === 'planung' ? [] : released),
                ]}
                actions={(row) => {
                    const record = byId.get(row.id);

                    return record && !isLocked ? (
                        <>
                            <RecordButton
                                resource="resources"
                                record={record}
                                hidden={
                                    row.is_calculated
                                        ? [
                                              'code',
                                              'unit',
                                              'budget',
                                              'sort_order',
                                          ]
                                        : ['code', 'sort_order']
                                }
                                ariaLabel={`${row.name} ändern`}
                            />
                            {row.is_calculated ? null : (
                                <DeleteRecordButton
                                    resource="resources"
                                    record={record}
                                    name={row.name}
                                />
                            )}
                        </>
                    ) : null;
                }}
            />
            {plan ? <BudgetLock plan={plan} /> : null}
        </AppLayout>
    );
}
