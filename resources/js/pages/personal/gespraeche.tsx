import { Link } from '@inertiajs/react';
import { Badge, buttonClasses } from '@eduksx/ui';
import DataList from '@/components/data-list';
import { RecordButton, useForm } from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { Names, Row } from '@/types/shared';

export type Review = Row & {
    user_id: string;
    review_type: string;
    held_on: string;
    status: string;
    is_shared: boolean;
    is_shared_with_administration: boolean;
    preparation?: string | null;
    result?: string | null;
};

/** Gespräche planen (STF-F-19). Vorbereitung und Ergebnis stehen nur im Dossier der Person. */
export default function Reviews({
    reviews,
    people,
}: {
    reviews: Review[];
    people: Names;
}) {
    const spec = useForm('staff-reviews');
    const rows = reviews.toSorted((a, b) => b.held_on.localeCompare(a.held_on));

    return (
        <AppLayout
            title="Gespräche"
            lead="Probezeit, Beurteilung, Besuche und Gespräche. Texte öffnen Sie im Dossier der Person, jede Einsicht wird protokolliert."
            actions={
                <RecordButton
                    resource="staff-reviews"
                    label="Gespräch planen"
                    fields={[
                        'user_id',
                        'school_id',
                        'review_type',
                        'held_on',
                        'status',
                        'lead_user_id',
                        'preparation',
                    ]}
                    defaults={{ status: 'planned' }}
                />
            }
        >
            <DataList
                label="Gespräche"
                rows={rows}
                empty="Noch keine Gespräche geplant."
                search={(row) => people[row.user_id] ?? ''}
                columns={[
                    {
                        key: 'date',
                        title: 'Datum',
                        sort: (row) => row.held_on,
                        render: (row) => day(row.held_on),
                    },
                    {
                        key: 'person',
                        title: 'Person',
                        sort: (row) => people[row.user_id] ?? '',
                        render: (row) => (
                            <span className="font-medium">
                                {people[row.user_id]}
                            </span>
                        ),
                    },
                    {
                        key: 'type',
                        title: 'Art',
                        sort: (row) => row.review_type,
                        render: (row) =>
                            labelOf(
                                spec?.fields.review_type.options,
                                row.review_type,
                            ),
                    },
                    {
                        key: 'status',
                        title: 'Stand',
                        sort: (row) => row.status,
                        render: (row) => (
                            <>
                                {labelOf(
                                    spec?.fields.status.options,
                                    row.status,
                                )}{' '}
                                {row.is_shared ? (
                                    <Badge variant="info">
                                        für die Person freigegeben
                                    </Badge>
                                ) : null}
                            </>
                        ),
                    },
                ]}
                actions={(row) => (
                    <Link
                        href={`/personal/dossier?person=${row.user_id}`}
                        aria-label={`Dossier von ${people[row.user_id]} öffnen`}
                        className={buttonClasses({
                            variant: 'ghost',
                            size: 'sm',
                        })}
                    >
                        Öffnen
                    </Link>
                )}
            />
        </AppLayout>
    );
}
