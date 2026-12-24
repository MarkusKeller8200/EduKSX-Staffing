import { Alert, Field, Input, LawViewer } from '@eduksx/ui';
import { useDeferredValue, useEffect, useState } from 'react';
import InfoLayout from '@/layouts/info-layout';

type Law = {
    short: string;
    title: string;
    number: string;
    url: string;
    as_of: string;
    sections: {
        title: string;
        paragraphs: {
            number: string;
            title: string;
            clauses: { number: string | null; text: string }[];
        }[];
    }[];
};

/** Gesetzestexte zu den Prüfregeln, mit Suche und Sprungzielen (STF-F-24, ST-L11). */
export default function Laws({ laws }: { laws: Law[] }) {
    const [query, setQuery] = useState('');
    const needle = useDeferredValue(query.trim().toLocaleLowerCase('de'));

    // Inertia zeichnet erst nach dem Laden: das Sprungziel einer Prüfregel danach ansteuern
    useEffect(() => {
        document
            .getElementById(decodeURIComponent(window.location.hash.slice(1)))
            ?.scrollIntoView();
    }, []);

    const shown = laws
        .map((law) => ({
            ...law,
            sections: law.sections
                .map(({ title, paragraphs }) => ({
                    title,
                    items: paragraphs
                        .filter((x) =>
                            `§ ${x.number} ${law.short} ${x.title} ${x.clauses.map(({ text }) => text).join(' ')}`
                                .toLocaleLowerCase('de')
                                .includes(needle),
                        )
                        .map((x) => ({
                            nr: x.number,
                            title: x.title,
                            // Absätze tragen im Erlass eigene Nummern, z. B. «1bis»
                            paragraphs: x.clauses.map(({ number, text }) =>
                                number ? `${number}  ${text}` : text,
                            ),
                        })),
                }))
                .filter(({ items }) => items.length > 0),
        }))
        .filter(({ sections }) => sections.length > 0);

    return (
        <InfoLayout
            title="Gesetzestexte"
            lead="Erlasse des Kantons Zürich, auf die sich die Prüfregeln stützen."
        >
            <Alert>
                Rechtlich verbindlich ist nur die amtliche Fassung des Kantons.
                Bitte vergleichen Sie vor einem Entscheid den Stand:{' '}
                {laws.map((law, i) => (
                    <span key={law.short}>
                        {i > 0 ? ', ' : ''}
                        <a
                            href={law.url}
                            target="_blank"
                            rel="noreferrer"
                            className="underline underline-offset-4"
                        >
                            {law.short}
                            <span className="sr-only"> (neuer Tab)</span>
                        </a>
                    </span>
                ))}
                .
            </Alert>
            <Field label="Suchen" className="max-w-md">
                <Input
                    type="search"
                    placeholder="z. B. Altersentlastung oder § 7"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                />
            </Field>
            <p role="status" className="sr-only">
                {needle
                    ? `${shown.reduce((sum, law) => sum + law.sections.reduce((n, x) => n + x.items.length, 0), 0)} Paragrafen gefunden`
                    : ''}
            </p>
            {shown.length === 0 ? (
                <p className="text-muted-foreground">
                    Kein Paragraf passt zu «{query}».
                </p>
            ) : (
                shown.map((law) => (
                    <LawViewer
                        key={law.short}
                        law={law.short}
                        title={law.title}
                        meta={`LS ${law.number} · Stand ${law.as_of}`}
                        sections={law.sections}
                        numbered={false}
                    />
                ))
            )}
        </InfoLayout>
    );
}
