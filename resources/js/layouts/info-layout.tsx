import { Head, usePage } from '@inertiajs/react';
import {
    AppHeader,
    buttonClasses,
    cn,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import AppTools from '@/components/app-tools';
import DemoBar from '@/components/demo-bar';
import StaffingFooter from '@/components/staffing-footer';
import AppLayout from '@/layouts/app-layout';
import type { SharedProps } from '@/types/shared';

/** Informationsseiten: angemeldet im gewohnten Rahmen, sonst mit einfacher Kopfzeile. Nie Personendaten. */
export default function InfoLayout({
    title,
    lead,
    children,
}: {
    title: string;
    lead: ReactNode;
    children: ReactNode;
}) {
    const { auth } = usePage<SharedProps>().props;
    const [view, setView] = useViewWidth();
    const [align] = useViewAlign();
    // Abkürzungen erklärt das EduKSX-Glossary (config/staffing.php)
    const explained = (
        <div data-glossary className="contents">
            {children}
        </div>
    );
    if (auth) {
        return (
            <AppLayout title={title} lead={lead}>
                {explained}
            </AppLayout>
        );
    }

    return (
        <div className="flex min-h-dvh flex-col">
            <Head title={title} />
            <AppHeader product="Staffing" homeUrl="/uebersicht">
                <AppTools view={view} onViewChange={setView} />
                <a
                    href="/anmelden"
                    className={buttonClasses({ variant: 'outline' })}
                >
                    Anmelden
                </a>
            </AppHeader>
            <DemoBar />
            <main
                id="inhalt"
                className={cn(
                    'flex w-full flex-1 flex-col gap-6 p-6',
                    viewAlignClass(align),
                    viewWidthClass(view),
                )}
            >
                <header
                    data-slot="page-header"
                    className="flex max-w-prose flex-col gap-2"
                >
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="text-muted-foreground">{lead}</p>
                </header>
                {explained}
            </main>
            <StaffingFooter view={view} align={viewAlignClass(align)} />
        </div>
    );
}

/** Abschnitt mit Fliesstext in Lesebreite. */
export function InfoSection({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section
            aria-labelledby={id}
            className="flex max-w-prose flex-col gap-3 [&_a]:underline [&_a]:underline-offset-4 [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-6"
        >
            <h2 id={id} className="scroll-mt-20 text-lg font-semibold">
                {title}
            </h2>
            {children}
        </section>
    );
}
