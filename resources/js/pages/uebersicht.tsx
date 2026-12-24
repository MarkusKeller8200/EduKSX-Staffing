import { Link, usePage } from '@inertiajs/react';
import { Alert, buttonClasses } from '@eduksx/ui';
import AccountNotices from '@/components/account-notices';
import type { AccountNotice } from '@/components/account-notices';
import CheckList from '@/components/check-list';
import { Figures, Panel, Section } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';
import { day, num, percent, today } from '@/lib/format';
import type { PageProps } from '@/types/shared';
import type { Check, Snapshot, Staffing } from '@/types/planning';

type Props = {
    notices: AccountNotice[];
    own: {
        survey_status: string | null;
        workloads: {
            school: string;
            school_year: string;
            snapshot: Snapshot | null;
        }[];
    };
    summary: {
        staffing: Staffing;
        classes: number;
        people: number;
        open_assignments: number;
        released: number;
        employed: number;
        changed: number;
        surveys: number;
        surveys_submitted: number;
        checks: Check[];
        deadlines: {
            id: string;
            due_on: string;
            title: string;
            responsible_role: string;
        }[];
    } | null;
};

/** Erster Blick: was offen ist und was als Nächstes ansteht. */
export default function Overview({ notices, own, summary }: Props) {
    const { auth, planning } = usePage<PageProps>().props;
    const isSurveyOpen =
        own.survey_status === 'invited' || own.survey_status === 'in_progress';
    const latest = own.workloads.find(({ snapshot }) => snapshot !== null);

    return (
        <AppLayout
            title={`Guten Tag, ${auth?.user.name.split(' ')[0] ?? ''}`}
            lead={
                planning?.plan
                    ? `${planning.school}, Schuljahr ${planning.school_year}`
                    : undefined
            }
        >
            <AccountNotices notices={notices} />
            {isSurveyOpen ? (
                <Alert
                    title="Ihre Pensenumfrage ist offen"
                    action={
                        <Link
                            href="/meine/umfrage"
                            className={buttonClasses({ size: 'sm' })}
                        >
                            Jetzt ausfüllen
                        </Link>
                    }
                >
                    Bitte teilen Sie der Schulleitung Ihre Wünsche für das
                    nächste Schuljahr mit.
                </Alert>
            ) : null}
            {summary ? <Summary summary={summary} /> : null}
            {summary === null || latest ? (
                <Section title="Mein Pensum">
                    {latest?.snapshot ? (
                        <p>
                            {latest.school}, {latest.school_year}:{' '}
                            <strong>
                                {percent(latest.snapshot.workload_percent)}
                            </strong>{' '}
                            mit {num(latest.snapshot.lessons)} Wochenlektionen.{' '}
                            <Link
                                href="/meine/pensum"
                                className="underline underline-offset-4"
                            >
                                Einzelheiten ansehen
                            </Link>
                        </p>
                    ) : (
                        <p className="text-muted-foreground">
                            Ihr Pensum erscheint hier, sobald die Schulleitung
                            es freigegeben hat.
                        </p>
                    )}
                </Section>
            ) : null}
            {auth?.can['care.write'] ? (
                <p>
                    <Link
                        href="/ablaeufe/tagesstrukturen"
                        className={buttonClasses({ variant: 'outline' })}
                    >
                        Angebote der Tagesstrukturen planen
                    </Link>
                </p>
            ) : null}
        </AppLayout>
    );
}

function Summary({ summary }: { summary: NonNullable<Props['summary']> }) {
    const now = today();

    return (
        <>
            <Figures
                items={[
                    {
                        label: 'VZE Berufsauftrag',
                        value: num(summary.staffing.fte),
                        hint: `${num(summary.staffing.lessons)} Wochenlektionen`,
                    },
                    {
                        label: 'Klassen und Personen',
                        value: `${summary.classes} / ${summary.people}`,
                        hint: `${summary.open_assignments} Einsätze mit offenen Lektionen`,
                    },
                    {
                        label: 'Pensen freigegeben',
                        value: `${summary.released} von ${summary.people}`,
                        hint: `${summary.employed} angestellt, ${summary.changed} seither geändert`,
                    },
                    {
                        label: 'Umfrage eingereicht',
                        value: `${summary.surveys_submitted} von ${summary.surveys}`,
                    },
                ]}
            />
            <Section
                title="Hinweise der Prüfregeln"
                description="Hinweise verhindern nichts. Sie zeigen, wo die Planung von Vorgaben abweicht."
            >
                <CheckList checks={summary.checks} limit={8} />
            </Section>
            <Section title="Nächste Fristen">
                {summary.deadlines.length === 0 ? (
                    <p className="text-muted-foreground">
                        Keine offenen Fristen.
                    </p>
                ) : (
                    <Panel>
                        <ul className="divide-y divide-border">
                            {summary.deadlines.map((deadline) => (
                                <li
                                    key={deadline.id}
                                    className="flex flex-wrap gap-x-4 px-4 py-2.5"
                                >
                                    <span className="w-24 tabular-nums">
                                        {day(deadline.due_on)}
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        {deadline.title}
                                        {deadline.due_on < now ? (
                                            <strong> (überfällig)</strong>
                                        ) : null}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {deadline.responsible_role}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                )}
            </Section>
        </>
    );
}
