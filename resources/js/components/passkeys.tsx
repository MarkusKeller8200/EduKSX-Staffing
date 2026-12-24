import { router } from '@inertiajs/react';
import { Alert, Button, Field, Input } from '@eduksx/ui';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ActionError, useAction } from '@/components/action-provider';
import { ConfirmButton } from '@/components/kit';
import { day } from '@/lib/format';
import {
    createPasskey,
    loginOptions,
    messageOf,
    readPasskey,
    supportsPasskeys,
} from '@/lib/passkey';

export type Passkey = {
    id: string;
    label: string;
    synced: boolean;
    created_on: string;
    last_used_on: string | null;
};

/** Anmelden ohne Passwort. Kann der Browser keine Passkeys, fehlt der Knopf. */
export function PasskeyLogin() {
    const [error, setError] = useState('');
    const [isBusy, setIsBusy] = useState(false);
    if (!supportsPasskeys()) {
        return null;
    }
    const login = async (): Promise<void> => {
        setError('');
        setIsBusy(true);
        try {
            const passkey = await readPasskey(await loginOptions());
            if (passkey !== null) {
                router.post(
                    '/anmelden/passkey',
                    { passkey },
                    {
                        onError: (errors) => setError(errors.passkey ?? ''),
                        onFinish: () => setIsBusy(false),
                    },
                );

                return;
            }
        } catch (cause) {
            setError(messageOf(cause));
        }
        setIsBusy(false);
    };

    return (
        <div className="flex flex-col gap-3">
            <Button
                variant="outline"
                loading={isBusy}
                onClick={() => void login()}
            >
                Mit Passkey anmelden
            </Button>
            {error ? (
                <Alert variant="destructive" announce>
                    {error}
                </Alert>
            ) : null}
        </div>
    );
}

/** Eigene Passkeys: einrichten und entfernen. */
export function PasskeyList({ passkeys }: { passkeys: Passkey[] }) {
    return (
        <>
            {passkeys.length > 0 ? (
                <ul className="flex max-w-md flex-col gap-2">
                    {passkeys.map((passkey) => (
                        <li
                            key={passkey.id}
                            className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-card p-3"
                        >
                            <div>
                                <span className="font-medium">
                                    {passkey.label}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    eingerichtet am {day(passkey.created_on)},{' '}
                                    {passkey.last_used_on
                                        ? `zuletzt verwendet am ${day(passkey.last_used_on)}`
                                        : 'noch nicht verwendet'}
                                </span>
                            </div>
                            <ConfirmButton
                                label="Entfernen"
                                variant="ghost"
                                ariaLabel={`Passkey ${passkey.label} entfernen`}
                                title={`Passkey «${passkey.label}» entfernen?`}
                                description="Bitte löschen Sie ihn danach auch auf dem Gerät oder im Passwort-Manager."
                                confirmLabel="Entfernen"
                                run={(action) =>
                                    action.run(
                                        'DELETE',
                                        `me/passkeys/${passkey.id}`,
                                        { done: 'Passkey entfernt' },
                                    )
                                }
                            />
                        </li>
                    ))}
                </ul>
            ) : (
                <p>Noch kein Passkey eingerichtet.</p>
            )}
            {supportsPasskeys() ? (
                <PasskeyForm />
            ) : (
                <p className="text-sm text-muted-foreground">
                    Dieser Browser unterstützt keine Passkeys.
                </p>
            )}
        </>
    );
}

function PasskeyForm() {
    const action = useAction();
    const [label, setLabel] = useState('');
    const [error, setError] = useState('');
    const submit = async (event: FormEvent): Promise<void> => {
        event.preventDefault();
        setError('');
        const options =
            await action.run<PublicKeyCredentialCreationOptionsJSON>(
                'POST',
                'me/passkeys/options',
            );
        if (!options?.data) {
            return;
        }
        try {
            const passkey = await createPasskey(options.data);
            if (
                passkey !== null &&
                (await action.run('POST', 'me/passkeys', {
                    body: { passkey, label: label.trim() },
                    done: 'Passkey eingerichtet',
                }))
            ) {
                setLabel('');
            }
        } catch (cause) {
            setError(messageOf(cause));
        }
    };

    return (
        <form
            onSubmit={(event) => void submit(event)}
            className="flex max-w-md flex-col gap-4"
        >
            <Field
                label="Bezeichnung"
                hint="Damit Sie das Gerät wiedererkennen, zum Beispiel «Laptop Büro»."
                error={action.errors.label}
                required
            >
                <Input
                    maxLength={40}
                    value={label}
                    onChange={(e) => setLabel(e.target.value)}
                />
            </Field>
            {error || action.errors.passkey ? (
                <Alert variant="destructive" announce>
                    {error || action.errors.passkey}
                </Alert>
            ) : (
                <ActionError action={action} />
            )}
            <Button
                type="submit"
                className="w-fit"
                loading={action.isBusy}
                disabled={label.trim() === ''}
            >
                Passkey einrichten
            </Button>
        </form>
    );
}
