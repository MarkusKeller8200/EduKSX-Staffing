import { Link, usePage } from '@inertiajs/react';
import { Checkbox, Dialog, Button } from '@eduksx/ui';
import { useState } from 'react';
import Comparison from '@/components/comparison';
import DataList from '@/components/data-list';
import { ConfirmButton, Panel, Section } from '@/components/kit';
import ReleaseActions from '@/components/release-actions';
import ReleaseStatus from '@/components/release-status';
import AppLayout from '@/layouts/app-layout';
import { day, num, percent } from '@/lib/format';
import { FOCUS_RING } from '@/lib/links';
import type { PageProps } from '@/types/shared';
import type { Release, WorkloadSummary } from '@/types/planning';

type Event = {
    id: string;
    text: string;
    person: string | null;
    actor: string | null;
    occurred_at: string;
};

/** Freigabe durch die Schulleitung, Anstellung durch die Schulverwaltung, Verlauf (STF-F-14, F-15). */
export default function Releases({
    workloads,
    releases,
    events,
}: {
    workloads: WorkloadSummary[];
    releases: Record<string, Release>;
    events: Event[];
}) {
    const { auth, planning } = usePage<PageProps>().props;
    const [selected, setSelected] = useState<string[]>([]);
    const [compared, setCompared] = useState<string | null>(null);
    const canRelease = auth?.can['releases.write'];
    const rows = workloads
        .map((row) => ({ ...row, id: row.staff_member_id }))
        .toSorted((a, b) => a.name.localeCompare(b.name, 'de'));
    const open = rows.filter(
        (row) => !releases[row.id] || releases[row.id].comparison.is_changed,
    );
    const chosen = selected.filter((id) => open.some((row) => row.id === id));
    const comparedRow = rows.find((row) => row.id === compared);

    return (
        <AppLayout
            title="Freigaben"
            lead="Die Schulleitung gibt Pensen frei, die Schulverwaltung stellt an. Änderungen nach der Freigabe erscheinen hier von selbst."
            actions={
                canRelease && chosen.length > 0 ? (
                    <ConfirmButton
                        label={`${chosen.length} Pensen freigeben`}
                        variant="default"
                        size="default"
                        title={`${chosen.length} Pensen freigeben?`}
                        description="Der heutige Stand jeder gewählten Person wird eingefroren."
                        confirmLabel="Freigeben"
                        tone="default"
                        run={async (action) => {
                            const result = await action.run(
                                'POST',
                                'org/releases/bulk',
                                {
                                    body: {
                                        staffing_plan_id: planning?.plan?.id,
                                        staff_member_ids: chosen,
                                    },
                                    done: 'Freigegeben',
                                },
                            );
                            if (result) {
                                setSelected([]);
                            }

                            return result;
                        }}
                    />
                ) : null
            }
        >
            <DataList
                label="Pensen und Freigaben"
                rows={rows}
                empty="Noch keine Personen in dieser Planung."
                search={(row) => row.name}
                toolbar={
                    canRelease ? (
                        <Checkbox
                            label={`Alle offenen wählen (${open.length})`}
                            checked={
                                open.length > 0 && chosen.length === open.length
                            }
                            indeterminate={
                                chosen.length > 0 && chosen.length < open.length
                            }
                            onChange={(e) =>
                                setSelected(
                                    e.target.checked
                                        ? open.map((row) => row.id)
                                        : [],
                                )
                            }
                        />
                    ) : null
                }
                columns={[
                    {
                        key: 'name',
                        title: 'Name',
                        sort: (row) => row.name,
                        render: (row) => (
                            <span className="flex items-center gap-2">
                                {canRelease ? (
                                    <Checkbox
                                        label={
                                            <span className="sr-only">
                                                {row.name} wählen
                                            </span>
                                        }
                                        disabled={!open.includes(row)}
                                        checked={chosen.includes(row.id)}
                                        onChange={(e) =>
                                            setSelected(
                                                e.target.checked
                                                    ? [...chosen, row.id]
                                                    : chosen.filter(
                                                          (id) => id !== row.id,
                                                      ),
                                            )
                                        }
                                    />
                                ) : null}
                                <Link
                                    href={`/planung/personen/${row.id}`}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {row.name}
                                </Link>
                            </span>
                        ),
                    },
                    {
                        key: 'lessons',
                        title: 'WL',
                        numeric: true,
                        render: (row) => num(row.lessons),
                    },
                    {
                        key: 'total',
                        title: 'Pensum',
                        numeric: true,
                        sort: (row) => row.total_percent,
                        render: (row) => percent(row.total_percent),
                    },
                    {
                        key: 'status',
                        title: 'Stand',
                        sort: (row) => releases[row.id]?.status ?? '',
                        render: (row) => (
                            <>
                                <ReleaseStatus release={releases[row.id]} />
                                {releases[row.id] ? (
                                    <span className="block text-xs text-muted-foreground">
                                        {day(releases[row.id].released_at)}
                                        {releases[row.id].administration_note
                                            ? ` · ${releases[row.id].administration_note}`
                                            : ''}
                                    </span>
                                ) : null}
                            </>
                        ),
                    },
                ]}
                actions={(row) => (
                    <>
                        {releases[row.id]?.comparison.is_changed ? (
                            <Button
                                size="sm"
                                variant="ghost"
                                aria-label={`Änderung bei ${row.name} vergleichen`}
                                onClick={() => setCompared(row.id)}
                            >
                                Vergleichen
                            </Button>
                        ) : null}
                        <ReleaseActions
                            memberId={row.id}
                            name={row.name}
                            release={releases[row.id]}
                        />
                    </>
                )}
            />
            <Section title="Verlauf">
                {events.length === 0 ? (
                    <p className="text-muted-foreground">
                        Noch keine Schritte.
                    </p>
                ) : (
                    <Panel>
                        <ul
                            // Rollbereich auch mit der Tastatur erreichbar (WCAG 2.1.1)
                            tabIndex={0}
                            aria-label="Verlauf"
                            className={`max-h-96 divide-y divide-border overflow-y-auto ${FOCUS_RING}`}
                        >
                            {events.map((event) => (
                                <li
                                    key={event.id}
                                    className="flex flex-wrap gap-x-4 px-4 py-2 text-sm"
                                >
                                    <span className="w-24 tabular-nums">
                                        {day(event.occurred_at)}
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        {event.person
                                            ? `${event.person}: `
                                            : ''}
                                        {event.text}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {event.actor ?? 'System'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                )}
            </Section>
            <Dialog
                open={comparedRow !== undefined}
                onOpenChange={() => setCompared(null)}
                title={`Änderung bei ${comparedRow?.name ?? ''}`}
                size="lg"
            >
                {comparedRow && releases[comparedRow.id] ? (
                    <Comparison
                        comparison={releases[comparedRow.id].comparison}
                    />
                ) : null}
            </Dialog>
        </AppLayout>
    );
}
