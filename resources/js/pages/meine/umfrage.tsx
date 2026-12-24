import { Alert, Button } from '@eduksx/ui';
import { useState } from 'react';
import { ActionError, useAction } from '@/components/action-provider';
import { ConfirmButton } from '@/components/kit';
import { RecordFields } from '@/components/record-form';
import AppLayout from '@/layouts/app-layout';
import { etagOf } from '@/lib/api';
import { day } from '@/lib/format';
import { initialValues, payload } from '@/lib/record';
import type { FormField, Row } from '@/types/shared';
import { Answers } from '../ablaeufe/umfrage';

type Props = {
    survey: (Row & { status: string; submitted_at: string | null }) | null;
    for: { school: string; school_year: string } | null;
    fields: Record<string, FormField>;
};

/** Eigene Pensenumfrage (STF-F-16): ausfüllen, zwischenspeichern, einreichen. */
export default function OwnSurvey({ survey, for: target, fields }: Props) {
    const isOpen =
        survey !== null && ['invited', 'in_progress'].includes(survey.status);

    return (
        <AppLayout
            title="Meine Pensenumfrage"
            lead={
                target
                    ? `Ihre Wünsche für das Schuljahr ${target.school_year}, ${target.school}. Nur die Schulleitung liest sie.`
                    : undefined
            }
        >
            {survey === null ? (
                <p className="text-muted-foreground">
                    Zurzeit gibt es keine Umfrage für Sie.
                </p>
            ) : isOpen ? (
                <SurveyForm
                    // Nach dem Speichern gilt der neue Stand für If-Match
                    key={survey.id}
                    survey={survey}
                    fields={fields}
                />
            ) : (
                <>
                    <Alert variant="success">
                        Eingereicht am {day(survey.submitted_at)}. Änderungen
                        besprechen Sie bitte mit der Schulleitung.
                    </Alert>
                    <Answers survey={survey} fields={fields} />
                </>
            )}
        </AppLayout>
    );
}

function SurveyForm({
    survey,
    fields,
}: {
    survey: Row;
    fields: Record<string, FormField>;
}) {
    const [values, setValues] = useState(() => initialValues(fields, survey));
    const action = useAction();
    const body = payload(fields, values);

    return (
        <form
            noValidate
            className="flex max-w-3xl flex-col gap-6"
            onSubmit={(event) => {
                event.preventDefault();
                void action.run('PATCH', 'me/workload-survey', {
                    body,
                    etag: etagOf(survey),
                    done: 'Zwischengespeichert',
                });
            }}
        >
            <ActionError action={action} />
            <RecordFields
                fields={fields}
                values={values}
                set={(name, value) =>
                    setValues((current) => ({ ...current, [name]: value }))
                }
                errors={action.errors}
                options={{}}
            />
            <div className="flex flex-wrap gap-2">
                <Button type="submit" variant="outline" loading={action.isBusy}>
                    Zwischenspeichern
                </Button>
                <ConfirmButton
                    label="Einreichen"
                    variant="default"
                    size="default"
                    title="Umfrage einreichen?"
                    description="Die Schulleitung liest danach Ihre Angaben. Ändern können Sie sie dann nicht mehr selbst."
                    confirmLabel="Einreichen"
                    tone="default"
                    run={async (submit) => {
                        const saved = await submit.run<Row>(
                            'PATCH',
                            'me/workload-survey',
                            { body, etag: etagOf(survey) },
                        );

                        return saved?.data
                            ? submit.run(
                                  'POST',
                                  'me/workload-survey/submission',
                                  {
                                      etag: etagOf(saved.data),
                                      done: 'Eingereicht. Vielen Dank.',
                                  },
                              )
                            : null;
                    }}
                />
            </div>
        </form>
    );
}
