import { Link } from '@inertiajs/react';
import { Badge, Button } from '@eduksx/ui';
import { useState } from 'react';
import { Panel } from '@/components/kit';
import LawLink from '@/components/law';
import type { Check } from '@/types/planning';

const LEVEL = {
    error: ['Fehler', 'destructive'],
    warning: ['Prüfen', 'warning'],
    info: ['Hinweis', 'info'],
} as const;

/** Hinweise der Prüfregeln mit Sprung zur Stelle und Rechtsgrundlage. */
export default function CheckList({
    checks,
    limit = checks.length,
}: {
    checks: Check[];
    limit?: number;
}) {
    const [isOpen, setIsOpen] = useState(false);
    if (checks.length === 0) {
        return <p>✓ Keine Hinweise.</p>;
    }
    const shown = isOpen ? checks : checks.slice(0, limit);

    return (
        <Panel>
            <ul className="divide-y divide-border">
                {shown.map((check) => {
                    const [label, variant] = LEVEL[check.level];

                    return (
                        <li
                            key={`${check.link}-${check.subject}-${check.text}`}
                            className="flex flex-wrap items-baseline gap-x-3 gap-y-1 px-4 py-2.5"
                        >
                            <Badge variant={variant}>{label}</Badge>
                            <span className="min-w-0 flex-1 basis-64">
                                <Link
                                    href={check.link}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {check.subject}
                                </Link>
                                : {check.text}
                            </span>
                            {check.law ? (
                                <span className="text-sm text-muted-foreground">
                                    <LawLink law={check.law} />
                                </span>
                            ) : null}
                        </li>
                    );
                })}
            </ul>
            {checks.length > limit ? (
                <Button
                    variant="ghost"
                    size="sm"
                    className="m-2"
                    onClick={() => setIsOpen(!isOpen)}
                >
                    {isOpen
                        ? 'Weniger zeigen'
                        : `Alle ${checks.length} Hinweise zeigen`}
                </Button>
            ) : null}
        </Panel>
    );
}
