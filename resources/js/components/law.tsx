import { Link } from '@inertiajs/react';
import { legalAnchor } from '@eduksx/ui';

export type Law = { act: string; paragraph: string; note: string };

/** Verweis einer Prüfregel auf die Bestimmung in der Hilfe (SF3, ST-L11). */
export default function LawLink({ law }: { law: Law }) {
    return (
        <Link
            href={`/hilfe/gesetze#${legalAnchor(law.act, law.paragraph)}`}
            className="whitespace-nowrap underline underline-offset-4"
        >
            § {law.paragraph}
            {law.note ? ` ${law.note}` : ''} {law.act}
        </Link>
    );
}
