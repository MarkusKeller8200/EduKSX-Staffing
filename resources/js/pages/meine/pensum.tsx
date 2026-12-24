import { Alert } from '@eduksx/ui';
import { Figures, Panel, Section } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';
import { day, num, percent } from '@/lib/format';
import type { Snapshot } from '@/types/planning';
import type { Row } from '@/types/shared';
import { DocumentLink } from '../personal/dossier';

type Props = {
    workloads: {
        staff_member_id: string;
        school: string;
        school_year: string;
        status: string | null;
        released_at: string | null;
        snapshot: Snapshot | null;
        remark: string | null;
    }[];
    reviews: (Row & { held_on: string; result: string | null })[];
    dossier: {
        id: string;
        category: string;
        title: string;
        entry_on: string;
        note: string | null;
        document_uri: string | null;
    }[];
};

/** Eigenes Pensum: nur der freigegebene Stand, nie ein Entwurf der Schulleitung (STF-NF-01). */
export default function OwnWorkload({ workloads, reviews, dossier }: Props) {
    return (
        <AppLayout
            title="Mein Pensum"
            lead="Sie sehen den Stand, den die Schulleitung freigegeben hat."
        >
            {workloads.length === 0 ? (
                <Alert>Sie sind noch in keiner Planung erfasst.</Alert>
            ) : null}
            {workloads.map((row) => (
                <Section
                    key={row.staff_member_id}
                    title={`${row.school}, Schuljahr ${row.school_year}`}
                    description={
                        row.released_at
                            ? `Freigegeben am ${day(row.released_at)}${row.status === 'employed' ? ', Anstellung erledigt' : ''}`
                            : undefined
                    }
                >
                    {row.snapshot ? (
                        <>
                            <Figures
                                items={[
                                    {
                                        label: 'Pensum',
                                        value: percent(
                                            row.snapshot.workload_percent,
                                        ),
                                    },
                                    {
                                        label: 'Wochenlektionen',
                                        value: num(row.snapshot.lessons),
                                    },
                                    {
                                        label: 'Stunden im Jahr',
                                        value: num(row.snapshot.hours, 0),
                                        hint: 'ohne die Pauschalen',
                                    },
                                ]}
                            />
                            <Panel className="p-4">
                                <ul className="list-disc pl-5">
                                    {row.snapshot.items.map((item) => (
                                        <li key={item}>{item}</li>
                                    ))}
                                </ul>
                            </Panel>
                            {row.remark ? (
                                <p className="max-w-prose whitespace-pre-line">
                                    {row.remark}
                                </p>
                            ) : null}
                        </>
                    ) : (
                        <p className="text-muted-foreground">
                            Noch nicht freigegeben.
                        </p>
                    )}
                </Section>
            ))}
            {reviews.length > 0 ? (
                <Section title="Freigegebene Gespräche">
                    <Panel>
                        <ul className="divide-y divide-border">
                            {reviews.map((review) => (
                                <li key={review.id} className="p-4">
                                    <strong>{day(review.held_on)}</strong>
                                    <p className="max-w-prose whitespace-pre-line">
                                        {review.result ??
                                            'Noch kein Ergebnis festgehalten.'}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </Section>
            ) : null}
            {dossier.length > 0 ? (
                <Section title="Freigegebene Einträge im Dossier">
                    <Panel>
                        <ul className="divide-y divide-border">
                            {dossier.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex flex-col gap-1 p-4"
                                >
                                    <strong>
                                        {day(entry.entry_on)} {entry.title}
                                    </strong>
                                    <span className="text-sm text-muted-foreground">
                                        {entry.category}
                                    </span>
                                    {entry.note ? (
                                        <p className="max-w-prose whitespace-pre-line">
                                            {entry.note}
                                        </p>
                                    ) : null}
                                    {entry.document_uri ? (
                                        <DocumentLink
                                            uri={entry.document_uri}
                                        />
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </Section>
            ) : null}
        </AppLayout>
    );
}
