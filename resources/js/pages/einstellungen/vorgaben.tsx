import { usePage } from '@inertiajs/react';
import { Alert, Badge } from '@eduksx/ui';
import { Panel, Section } from '@/components/kit';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { num } from '@/lib/format';
import { labelOf, sizesText } from '@/lib/record';
import type { FormField, Names, PageProps, Row } from '@/types/shared';

type Parameters = Row & {
    school_year_id: string;
    school_level: string;
    is_verified: boolean;
    source: string | null;
    age_bands: {
        maximum_age: number;
        net_hours: number;
        vacation_days: number;
    }[];
};

const HEAD = new Set([
    'school_year_id',
    'school_level',
    'is_verified',
    'source',
    'age_bands',
]);

/** Kantonale Vorgaben je Schuljahr und Stufe mit Quelle (STF-F-01). Frühere Schuljahre behalten ihre Werte. */
export default function ParametersPage({
    parameters,
    years,
}: {
    parameters: Parameters[];
    years: Names;
}) {
    const { planning } = usePage<PageProps>().props;
    const spec = useForm('planning-parameters');
    const rows = parameters.toSorted(
        (a, b) =>
            (years[b.school_year_id] ?? '').localeCompare(
                years[a.school_year_id] ?? '',
            ) || a.school_level.localeCompare(b.school_level),
    );
    const level = (value: string): string =>
        labelOf(spec?.fields.school_level.options, value);
    const show = (field: FormField, value: unknown): string =>
        field.type === 'json'
            ? sizesText(value)
            : typeof value === 'number'
              ? num(value, 4)
              : typeof value === 'string'
                ? value
                : '–';

    return (
        <AppLayout
            title="Kantonale Vorgaben"
            lead="Jedes Schuljahr hat eigene Werte. So bleiben frühere Berechnungen gleich, wenn der Kanton etwas ändert."
            actions={
                <RecordButton
                    resource="planning-parameters"
                    label="Vorgaben erfassen"
                    defaults={{
                        ...rows.at(0),
                        school_year_id: planning?.plan?.school_year_id,
                        is_verified: false,
                    }}
                    description="Die Felder sind mit den neusten Werten vorausgefüllt. Bitte mit der Weisung des Volksschulamts vergleichen."
                />
            }
        >
            {rows.some((row) => !row.is_verified) ? (
                <Alert variant="warning" title="Noch nicht geprüft">
                    Werte mit «ungeprüft» stammen aus dem Prototyp. Bitte
                    vergleichen Sie jede Zahl mit dem Originaldokument und
                    setzen Sie danach «Mit Original abgeglichen».
                </Alert>
            ) : null}
            {rows.map((row) => (
                <Section
                    key={row.id}
                    title={
                        <>
                            {years[row.school_year_id]},{' '}
                            {level(row.school_level)}{' '}
                            {row.is_verified ? (
                                <Badge variant="success">geprüft</Badge>
                            ) : (
                                <Badge variant="warning">ungeprüft</Badge>
                            )}
                        </>
                    }
                    description={
                        row.source ? `Quelle: ${row.source}` : undefined
                    }
                    action={
                        <span className="flex gap-1">
                            <RecordButton
                                resource="planning-parameters"
                                record={row}
                                ariaLabel={`Vorgaben ${years[row.school_year_id]} ${level(row.school_level)} ändern`}
                            />
                            <DeleteRecordButton
                                resource="planning-parameters"
                                record={row}
                                name={`Vorgaben ${years[row.school_year_id]} ${level(row.school_level)}`}
                            />
                        </span>
                    }
                >
                    <Panel>
                        <details>
                            <summary className="cursor-pointer px-4 py-3 font-medium">
                                Alle Werte zeigen
                            </summary>
                            <dl className="grid gap-x-8 px-4 pb-4 md:grid-cols-2">
                                {Object.entries(spec?.fields ?? {})
                                    .filter(([name]) => !HEAD.has(name))
                                    .map(([name, field]) => (
                                        <div
                                            key={name}
                                            className="flex justify-between gap-4 border-b border-border py-1.5"
                                        >
                                            <dt>
                                                {field.label}
                                                {field.hint ? (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {field.hint}
                                                    </span>
                                                ) : null}
                                            </dt>
                                            <dd className="tabular-nums">
                                                {show(field, row[name])}
                                            </dd>
                                        </div>
                                    ))}
                                {row.age_bands.map((band, i) => (
                                    <div
                                        key={band.maximum_age}
                                        className="flex justify-between gap-4 border-b border-border py-1.5"
                                    >
                                        <dt>
                                            Netto-Jahresarbeitszeit{' '}
                                            {i === row.age_bands.length - 1
                                                ? `ab ${(row.age_bands.at(i - 1)?.maximum_age ?? 0) + 1} Jahren`
                                                : `bis ${band.maximum_age} Jahre`}
                                        </dt>
                                        <dd className="tabular-nums">
                                            {num(band.net_hours)} h,{' '}
                                            {band.vacation_days} Ferientage
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </details>
                    </Panel>
                </Section>
            ))}
        </AppLayout>
    );
}
