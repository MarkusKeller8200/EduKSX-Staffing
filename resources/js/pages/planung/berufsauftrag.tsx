import { Badge, Tabs } from '@eduksx/ui';
import DataList from '@/components/data-list';
import {
    DeleteRecordButton,
    RecordButton,
    useForm,
} from '@/components/record-form';
import type { Visible } from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { names, num } from '@/lib/format';
import { labelOf } from '@/lib/record';
import type { Names, Row } from '@/types/shared';

type Duty = Row & {
    name: string;
    code: string | null;
    area: string;
    funding_type: string;
    rule_type: string;
    hours: number | null;
    base_hours: number | null;
    maximum_hours: number | null;
    is_relief: boolean;
    is_office: boolean;
    is_custodianship: boolean;
    is_compensated: boolean;
    target_hours: number | null;
    description: string | null;
    participants: { staff_member_id: string; hours_override: number | null }[];
};

/** Felder je Regel; die übrigen bleiben leer. */
const visible: Visible = (name, values) => {
    const isLinear = values.rule_type === 'linear';
    if (
        ['base_hours', 'base_up_to_lessons', 'full_from_lessons'].includes(name)
    ) {
        return isLinear;
    }

    return true;
};

/** Gefässe des Berufsauftrags sowie Ämter und Kustodien (STF-F-11). */
export default function Duties({
    duties,
    hours,
    people,
}: {
    duties: Duty[];
    hours: Record<string, Record<string, number>>;
    people: Names;
}) {
    const spec = useForm('job-duties');
    const total = (duty: Duty): number =>
        Object.values(hours[duty.id] ?? {}).reduce((sum, x) => sum + x, 0);
    const tabs = [
        {
            id: 'aufgaben',
            title: 'Aufgaben',
            rows: duties.filter((x) => !x.is_office && !x.is_custodianship),
            defaults: {},
        },
        {
            id: 'aemter',
            title: 'Ämter und Kustodien',
            rows: duties.filter((x) => x.is_office || x.is_custodianship),
            defaults: { is_office: true },
        },
    ];

    return (
        <AppLayout
            title="Berufsauftrag"
            lead="Aufgaben ausserhalb des Unterrichts. Sie kommen aus den Pauschalen der Lehrpersonen oder werden zusätzlich angerechnet."
        >
            <Tabs
                label="Berufsauftrag"
                tabs={tabs.map((tab) => ({
                    id: tab.id,
                    title: `${tab.title} (${tab.rows.length})`,
                    content: (
                        <DataList
                            label={tab.title}
                            rows={tab.rows}
                            empty="Noch nichts erfasst."
                            search={(row) =>
                                `${row.name} ${row.code ?? ''} ${names(
                                    row.participants.map(
                                        (x) => x.staff_member_id,
                                    ),
                                    people,
                                )}`
                            }
                            toolbar={
                                <span className="ml-auto">
                                    <RecordButton
                                        resource="job-duties"
                                        label="Aufgabe erfassen"
                                        defaults={{
                                            rule_type: 'fixed',
                                            funding_type: 'allowance',
                                            ...tab.defaults,
                                        }}
                                        visible={visible}
                                    />
                                </span>
                            }
                            columns={[
                                {
                                    key: 'name',
                                    title: 'Aufgabe',
                                    sort: (row) => row.name,
                                    render: (row) => (
                                        <>
                                            <span className="font-medium">
                                                {row.name}
                                            </span>{' '}
                                            {row.is_custodianship ? (
                                                <Badge variant="secondary">
                                                    Kustodie
                                                </Badge>
                                            ) : null}
                                            {row.is_relief ? (
                                                <Badge variant="info">
                                                    Entlastung
                                                </Badge>
                                            ) : null}
                                            {row.is_compensated ? (
                                                <Badge variant="outline">
                                                    separat entschädigt
                                                </Badge>
                                            ) : null}
                                            {row.description ? (
                                                <span className="block text-xs text-muted-foreground">
                                                    {row.description}
                                                </span>
                                            ) : null}
                                        </>
                                    ),
                                },
                                {
                                    key: 'area',
                                    title: 'Bereich',
                                    sort: (row) => row.area,
                                    render: (row) =>
                                        labelOf(
                                            spec?.fields.area.options,
                                            row.area,
                                        ),
                                },
                                {
                                    key: 'funding',
                                    title: 'Art',
                                    wideOnly: true,
                                    render: (row) =>
                                        `${labelOf(spec?.fields.funding_type.options, row.funding_type)}, ${labelOf(spec?.fields.rule_type.options, row.rule_type)}`,
                                },
                                {
                                    key: 'people',
                                    title: 'Beteiligt',
                                    render: (row) =>
                                        row.participants.length > 6
                                            ? `${row.participants.length} Personen`
                                            : names(
                                                  row.participants.map(
                                                      (x) => x.staff_member_id,
                                                  ),
                                                  people,
                                              ) || '–',
                                },
                                {
                                    key: 'hours',
                                    title: 'Stunden verplant',
                                    numeric: true,
                                    sort: total,
                                    render: (row) =>
                                        `${num(total(row), 1)}${row.target_hours !== null ? ` von ${num(row.target_hours, 1)}` : ''}`,
                                },
                            ]}
                            actions={
                                spec?.can_write
                                    ? (row) => (
                                          <>
                                              <RecordButton
                                                  resource="job-duties"
                                                  record={row}
                                                  fields={['participants']}
                                                  label="Beteiligte"
                                                  title={`${row.name}: Beteiligte`}
                                                  description="Abweichende Stunden nur angeben, wenn die Regel für diese Person nicht gilt."
                                                  ariaLabel={`Beteiligte an ${row.name}`}
                                              />
                                              <RecordButton
                                                  resource="job-duties"
                                                  record={row}
                                                  visible={visible}
                                                  ariaLabel={`${row.name} ändern`}
                                              />
                                              <DeleteRecordButton
                                                  resource="job-duties"
                                                  record={row}
                                                  name={row.name}
                                              />
                                          </>
                                      )
                                    : undefined
                            }
                        />
                    ),
                }))}
            />
        </AppLayout>
    );
}
