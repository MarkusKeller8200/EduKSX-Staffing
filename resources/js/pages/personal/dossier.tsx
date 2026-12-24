import { router } from '@inertiajs/react';
import { Alert, Badge, Combobox, Field } from '@eduksx/ui';
import type { ReactNode } from 'react';
import { Panel, Section } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { day, today } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { Names, Row } from '@/types/shared';
import type { Review } from './gespraeche';

type Entry = Row & {
    dossier_category_id: string;
    title: string;
    entry_on: string;
    note: string | null;
    document_uri: string | null;
    is_shared: boolean;
    is_shared_with_administration: boolean;
};

type Category = {
    id: string;
    name: string;
    is_employment: boolean;
    templates: string[];
};

/** Personaldossier einer Person (STF-F-20): Einträge je Kategorie, Dokumente nur als Verweis in die Ablage. */
export default function Dossier({
    people,
    person,
    categories,
}: {
    people: Names;
    person: {
        id: string;
        name: string;
        entries: Entry[];
        reviews: Review[];
    } | null;
    categories: Category[];
}) {
    return (
        <AppLayout
            title={person ? `Dossier von ${person.name}` : 'Personaldossier'}
            lead="Besonders schützenswerte Daten: Jede Einsicht wird mit Datum und Person protokolliert."
        >
            <Field label="Person" className="max-w-md">
                <Combobox
                    options={Object.entries(people)
                        .map(([value, label]) => ({ value, label }))
                        .toSorted((a, b) =>
                            a.label.localeCompare(b.label, 'de'),
                        )}
                    value={person?.id ?? null}
                    onChange={(value) =>
                        router.visit(
                            value
                                ? `/personal/dossier?person=${value}`
                                : '/personal/dossier',
                        )
                    }
                    placeholder="Suchen und wählen"
                />
            </Field>
            {person ? (
                <PersonFile person={person} categories={categories} />
            ) : (
                <Alert>
                    Wählen Sie eine Person. Erst dann werden Einträge geladen.
                </Alert>
            )}
        </AppLayout>
    );
}

function PersonFile({
    person,
    categories,
}: {
    person: { id: string; name: string; entries: Entry[]; reviews: Review[] };
    categories: Category[];
}) {
    const reviewForm = useForm('staff-reviews');
    const known = new Set(categories.map(({ id }) => id));
    // Freigegebene Einträge aus Kategorien, die diese Rolle sonst nicht sieht
    const other = person.entries.filter(
        (entry) => !known.has(entry.dossier_category_id),
    );
    const groups = [
        ...categories.map((category) => ({
            ...category,
            entries: person.entries.filter(
                (entry) => entry.dossier_category_id === category.id,
            ),
        })),
        ...(other.length > 0
            ? [
                  {
                      id: 'andere',
                      name: 'Freigegebene Einträge',
                      templates: [] as string[],
                      entries: other,
                  },
              ]
            : []),
    ];

    return (
        <>
            {reviewForm?.can_write || person.reviews.length > 0 ? (
                <Section
                    title="Gespräche"
                    action={
                        <RecordButton
                            resource="staff-reviews"
                            label="Gespräch erfassen"
                            variant="outline"
                            hidden={['user_id']}
                            defaults={{ status: 'planned' }}
                            extra={() => ({ user_id: person.id })}
                        />
                    }
                >
                    <Records
                        rows={person.reviews.toSorted((a, b) =>
                            b.held_on.localeCompare(a.held_on),
                        )}
                        empty="Noch keine Gespräche."
                        render={(review) => ({
                            date: review.held_on,
                            title: `${labelOf(reviewForm?.fields.review_type.options, review.review_type)} (${labelOf(reviewForm?.fields.status.options, review.status)})`,
                            texts: [
                                ['Vorbereitung', review.preparation ?? null],
                                ['Ergebnis', review.result ?? null],
                            ],
                            actions: (
                                <>
                                    <RecordButton
                                        resource="staff-reviews"
                                        record={review}
                                        hidden={['user_id', 'school_id']}
                                        ariaLabel={`Gespräch vom ${day(review.held_on)} ändern`}
                                    />
                                    <DeleteRecordButton
                                        resource="staff-reviews"
                                        record={review}
                                        name={`Gespräch vom ${day(review.held_on)}`}
                                    />
                                </>
                            ),
                        })}
                    />
                </Section>
            ) : null}
            {groups.map((group) => (
                <Section
                    key={group.id}
                    title={group.name}
                    description={
                        group.templates.length > 0
                            ? `Üblich sind: ${group.templates.join(', ')}.`
                            : undefined
                    }
                    action={
                        known.has(group.id) ? (
                            <RecordButton
                                resource="dossier-entries"
                                label="Eintrag erfassen"
                                ariaLabel={`Eintrag in «${group.name}» erfassen`}
                                title={`${group.name}: Eintrag erfassen`}
                                variant="outline"
                                defaults={{ entry_on: today() }}
                                hidden={[
                                    'user_id',
                                    'dossier_category_id',
                                    'staff_review_id',
                                ]}
                                extra={() => ({
                                    user_id: person.id,
                                    dossier_category_id: group.id,
                                })}
                            />
                        ) : null
                    }
                >
                    <Records
                        rows={group.entries.toSorted((a, b) =>
                            b.entry_on.localeCompare(a.entry_on),
                        )}
                        empty="Keine Einträge."
                        render={(entry) => ({
                            date: entry.entry_on,
                            title: entry.title,
                            texts: [['Notiz', entry.note]],
                            link: entry.document_uri,
                            actions: (
                                <>
                                    <RecordButton
                                        resource="dossier-entries"
                                        record={entry}
                                        hidden={[
                                            'user_id',
                                            'school_id',
                                            'staff_review_id',
                                        ]}
                                        ariaLabel={`${entry.title} ändern`}
                                    />
                                    <DeleteRecordButton
                                        resource="dossier-entries"
                                        record={entry}
                                        name={entry.title}
                                    />
                                </>
                            ),
                        })}
                    />
                </Section>
            ))}
        </>
    );
}

type Shown = {
    date: string;
    title: string;
    texts: [string, string | null][];
    link?: string | null;
    actions: ReactNode;
};

function Records<
    T extends Row & {
        is_shared: boolean;
        is_shared_with_administration: boolean;
    },
>({
    rows,
    empty,
    render,
}: {
    rows: T[];
    empty: string;
    render: (row: T) => Shown;
}) {
    if (rows.length === 0) {
        return <p className="text-muted-foreground">{empty}</p>;
    }

    return (
        <Panel>
            <ul className="divide-y divide-border">
                {rows.map((row) => {
                    const { date, title, texts, link, actions } = render(row);

                    return (
                        <li key={row.id} className="flex flex-col gap-2 p-4">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="tabular-nums">
                                    {day(date)}
                                </span>
                                <span className="font-medium">{title}</span>
                                {row.is_shared ? (
                                    <Badge variant="info">
                                        für die Person freigegeben
                                    </Badge>
                                ) : null}
                                {row.is_shared_with_administration ? (
                                    <Badge variant="info">
                                        für die Schulverwaltung freigegeben
                                    </Badge>
                                ) : null}
                                <span className="ml-auto flex gap-1">
                                    {actions}
                                </span>
                            </div>
                            {texts.map(([label, text]) =>
                                text ? (
                                    <div key={label}>
                                        <h3 className="text-sm text-muted-foreground">
                                            {label}
                                        </h3>
                                        <p className="max-w-prose whitespace-pre-line">
                                            {text}
                                        </p>
                                    </div>
                                ) : null,
                            )}
                            {link ? <DocumentLink uri={link} /> : null}
                        </li>
                    );
                })}
            </ul>
        </Panel>
    );
}

/** Verweis in die Ablage; nur https wird zum Link, alles andere bleibt Text (z. B. ein Pfad im Netzlaufwerk). */
export function DocumentLink({ uri }: { uri: string }) {
    return uri.startsWith('https://') ? (
        <a
            href={uri}
            target="_blank"
            rel="noreferrer"
            className="w-fit underline underline-offset-4"
        >
            Dokument in der Ablage öffnen
            <span className="sr-only"> (neuer Tab)</span>
        </a>
    ) : (
        <p className="text-sm break-all">Ablage: {uri}</p>
    );
}
