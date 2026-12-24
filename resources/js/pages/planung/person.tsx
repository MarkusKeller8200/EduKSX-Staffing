import { Alert, Button } from '@eduksx/ui';
import Comparison from '@/components/comparison';
import { Figures, Panel, Section } from '@/components/kit';
import LawLink from '@/components/law';
import PersonButton from '@/components/person-button';
import ReleaseActions from '@/components/release-actions';
import ReleaseStatus from '@/components/release-status';
import WorkloadView from '@/components/workload-view';
import AppLayout from '@/layouts/app-layout';
import { day, num, percent, signed } from '@/lib/format';
import type { Row } from '@/types/shared';
import type { Release, Workload } from '@/types/planning';

type Props = {
    member: Row & { remark: string | null; workload_remark: string | null };
    name: string;
    short_name: string | null;
    workload: Workload;
    release: Release | null;
};

/** Pensenübersicht einer Person, auch zum Drucken. */
export default function Member({
    member,
    name,
    short_name,
    workload: w,
    release,
}: Props) {
    return (
        <AppLayout
            title={name}
            lead={
                [
                    short_name,
                    w.age !== null && `${w.age} Jahre`,
                    `Netto-Jahresarbeitszeit ${num(w.net_annual_hours, 0)} h`,
                    `${w.vacation_days} Ferientage`,
                ]
                    .filter(Boolean)
                    .join(' · ') || undefined
            }
            back={{ href: '/planung/personen', label: 'Personen und Pensen' }}
            actions={
                <>
                    <Button variant="outline" onClick={() => window.print()}>
                        Drucken
                    </Button>
                    <PersonButton record={member} name={name} />
                    <ReleaseActions
                        memberId={member.id}
                        name={name}
                        release={release ?? undefined}
                    />
                </>
            }
        >
            <Figures
                items={[
                    {
                        label: 'Pensum',
                        value: percent(w.total_percent),
                        hint:
                            w.other_percent > 0
                                ? `davon ${percent(w.other_percent)} weitere Anstellung`
                                : undefined,
                    },
                    {
                        label: 'Vereinbart',
                        value: percent(w.agreed?.percent),
                        hint: w.agreed
                            ? `${signed(w.agreed.difference_hours, 0)} h gegenüber dem Soll`
                            : undefined,
                    },
                    {
                        label: 'Wochenlektionen',
                        value: num(w.lessons),
                        hint: `${num(w.teaching_hours, 0)} h Unterricht`,
                    },
                    {
                        label: 'Anteil Unterricht',
                        value: percent(w.teaching_share_percent),
                        hint: `kantonal ${percent(w.cantonal_percent)}, kommunal ${percent(w.municipal_percent)}`,
                    },
                ]}
            />
            {w.findings.length > 0 ? (
                <Alert variant="warning" title="Bitte prüfen">
                    <ul className="list-disc pl-5">
                        {w.findings.map((finding) => (
                            <li key={finding.key + finding.text}>
                                {finding.text}
                                {finding.law ? (
                                    <>
                                        {' '}
                                        (<LawLink law={finding.law} />)
                                    </>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </Alert>
            ) : null}
            <Section title="Freigabe">
                <div className="flex flex-wrap items-center gap-3">
                    <ReleaseStatus release={release ?? undefined} />
                    {release ? (
                        <span className="text-sm text-muted-foreground">
                            freigegeben am {day(release.released_at)}
                            {release.employed_at
                                ? `, angestellt am ${day(release.employed_at)}`
                                : ''}
                            {release.administration_note
                                ? `. Rückmeldung: ${release.administration_note}`
                                : ''}
                        </span>
                    ) : null}
                </div>
                {release?.comparison.is_changed ? (
                    <Panel className="p-4">
                        <Comparison comparison={release.comparison} />
                    </Panel>
                ) : null}
            </Section>
            <WorkloadView workload={w} />
            {member.workload_remark ? (
                <Section title="Bemerkung zum Pensum">
                    <p className="max-w-prose whitespace-pre-line">
                        {member.workload_remark}
                    </p>
                </Section>
            ) : null}
            {member.remark ? (
                <div className="print:hidden">
                    <Section
                        title="Interne Bemerkung"
                        description="Sehen nur Schulleitung und Schulverwaltung."
                    >
                        <p className="max-w-prose whitespace-pre-line">
                            {member.remark}
                        </p>
                    </Section>
                </div>
            ) : null}
        </AppLayout>
    );
}
