import { usePage } from '@inertiajs/react';
import { Field, Textarea } from '@eduksx/ui';
import { useState } from 'react';
import { ConfirmButton, FormDialog } from '@/components/kit';
import { etagOf } from '@/lib/api';
import type { PageProps } from '@/types/shared';
import type { Release } from '@/types/planning';

/** Schritte einer Freigabe je Recht: freigeben, zurückziehen (Schulleitung), anstellen, quittieren (Schulverwaltung). */
export default function ReleaseActions({
    memberId,
    name,
    release,
}: {
    memberId: string;
    name: string;
    release?: Release;
}) {
    const can = usePage<PageProps>().props.auth?.can ?? {};
    const [note, setNote] = useState('');
    const isChanged = release?.comparison.is_changed ?? false;

    return (
        <>
            {can['releases.write'] && (!release || isChanged) ? (
                <ConfirmButton
                    label={release ? 'Neu freigeben' : 'Freigeben'}
                    ariaLabel={`Pensum von ${name}: ${release ? 'Neu freigeben' : 'Freigeben'}`}
                    title={`Pensum von ${name} freigeben?`}
                    description="Der heutige Stand wird eingefroren. Die Person sieht ihn, die Schulverwaltung kann anstellen."
                    confirmLabel="Freigeben"
                    tone="default"
                    run={(action) =>
                        action.run(
                            'POST',
                            `org/staff-members/${memberId}/release`,
                            { body: { remark: null }, done: 'Freigegeben' },
                        )
                    }
                />
            ) : null}
            {can['releases.write'] && release?.status === 'released' ? (
                <ConfirmButton
                    label="Zurückziehen"
                    variant="ghost"
                    ariaLabel={`Freigabe von ${name} zurückziehen`}
                    title={`Freigabe von ${name} zurückziehen?`}
                    confirmLabel="Zurückziehen"
                    run={(action) =>
                        action.run(
                            'POST',
                            `org/releases/${release.id}/withdrawal`,
                            {
                                etag: etagOf(release),
                                done: 'Freigabe zurückgezogen',
                            },
                        )
                    }
                />
            ) : null}
            {can['releases.employ'] && release?.status === 'released' ? (
                <FormDialog
                    label="Anstellung erledigt"
                    ariaLabel={`${name}: Anstellung erledigt`}
                    title={`Anstellung von ${name}`}
                    description="Sie melden der Schulleitung, dass die Anstellung erledigt ist."
                    submitLabel="Als erledigt melden"
                    onOpen={() => setNote('')}
                    save={(action) =>
                        action.run(
                            'POST',
                            `org/releases/${release.id}/employment`,
                            {
                                body: {
                                    administration_note: note.trim() || null,
                                },
                                etag: etagOf(release),
                                done: 'Als erledigt gemeldet',
                            },
                        )
                    }
                >
                    {({ errors }) => (
                        <Field
                            label="Rückmeldung an die Schulleitung"
                            hint="freiwillig"
                            error={errors.administration_note}
                        >
                            <Textarea
                                maxLength={1000}
                                value={note}
                                onChange={(e) => setNote(e.target.value)}
                            />
                        </Field>
                    )}
                </FormDialog>
            ) : null}
            {can['releases.employ'] &&
            release?.changed_at &&
            !release.acknowledged_at ? (
                <ConfirmButton
                    label="Quittieren"
                    variant="outline"
                    ariaLabel={`Änderung bei ${name} quittieren`}
                    title={`Änderung bei ${name} zur Kenntnis genommen?`}
                    confirmLabel="Quittieren"
                    tone="default"
                    run={(action) =>
                        action.run(
                            'POST',
                            `org/releases/${release.id}/acknowledgement`,
                            { etag: etagOf(release), done: 'Quittiert' },
                        )
                    }
                />
            ) : null}
        </>
    );
}
