import { usePage } from '@inertiajs/react';
import { Combobox, Field, Input } from '@eduksx/ui';
import { RecordButton } from '@/components/record-form';
import type { PageProps, Row } from '@/types/shared';

const text = (value: unknown): string =>
    typeof value === 'string' ? value : '';

/** Person in die Planung aufnehmen oder ändern. Neue Personen entstehen ohne Konto; das legt die Administration an. */
export default function PersonButton({
    record = null,
    name,
}: {
    record?: Row | null;
    name?: string;
}) {
    const { options } = usePage<PageProps>().props;

    return (
        <RecordButton
            resource="staff-members"
            record={record}
            label={record ? 'Ändern' : 'Person aufnehmen'}
            title={record ? `${name} ändern` : 'Person aufnehmen'}
            ariaLabel={record ? `${name} ändern` : undefined}
            hidden={['user_id']}
            extra={(values) =>
                record
                    ? {}
                    : text(values.user_id)
                      ? { user_id: values.user_id }
                      : {
                            person_name: text(values.person_name),
                            person_short_name:
                                text(values.person_short_name) || null,
                        }
            }
            before={
                record
                    ? undefined
                    : (values, set, errors) => (
                          <div className="grid gap-4 sm:grid-cols-2">
                              <Field
                                  label="Schon erfasste Person"
                                  hint="leer lassen für eine neue Person"
                                  error={errors.user_id}
                                  className="sm:col-span-2"
                              >
                                  <Combobox
                                      options={options?.people ?? []}
                                      value={text(values.user_id) || null}
                                      onChange={(value) =>
                                          set('user_id', value ?? '')
                                      }
                                      placeholder="Suchen und wählen"
                                  />
                              </Field>
                              {text(values.user_id) ? null : (
                                  <>
                                      <Field
                                          label="Name"
                                          error={errors.person_name}
                                          required
                                      >
                                          <Input
                                              value={text(values.person_name)}
                                              maxLength={120}
                                              autoComplete="off"
                                              onChange={(e) =>
                                                  set(
                                                      'person_name',
                                                      e.target.value,
                                                  )
                                              }
                                          />
                                      </Field>
                                      <Field
                                          label="Kürzel"
                                          hint="für die Matrix"
                                          error={errors.person_short_name}
                                      >
                                          <Input
                                              value={text(
                                                  values.person_short_name,
                                              )}
                                              maxLength={10}
                                              autoComplete="off"
                                              onChange={(e) =>
                                                  set(
                                                      'person_short_name',
                                                      e.target.value,
                                                  )
                                              }
                                          />
                                      </Field>
                                  </>
                              )}
                          </div>
                      )
            }
        />
    );
}
