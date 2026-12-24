import { useForm } from '@inertiajs/react';
import { Alert, Button, buttonClasses, Field, Input } from '@eduksx/ui';
import type { FormEvent } from 'react';
import AccountNotices from '@/components/account-notices';
import type { AccountNotice } from '@/components/account-notices';
import { PasskeyList } from '@/components/passkeys';
import type { Passkey } from '@/components/passkeys';
import { Section } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';

type Props = {
    account: { name: string; email: string; has_two_factor: boolean };
    needsTwoFactor: boolean;
    /** null: zuerst den zweiten Faktor einrichten */
    passkeys: Passkey[] | null;
    notices: AccountNotice[];
};

/** Eigenes Konto: zweiter Faktor, Passwort und Auskunft (IDG). */
export default function Account({
    account,
    needsTwoFactor,
    passkeys,
    notices,
}: Props) {
    return (
        <AppLayout title="Konto" lead={`${account.name}, ${account.email}`}>
            <AccountNotices notices={notices} />
            <Section
                title="Zweiter Faktor"
                description="Ein Code aus einer Authenticator-App zusätzlich zum Passwort."
            >
                {account.has_two_factor ? (
                    <p>✓ Eingerichtet</p>
                ) : (
                    <>
                        {needsTwoFactor ? (
                            <Alert variant="warning">
                                Ihre Aufgabe verlangt einen zweiten Faktor.
                            </Alert>
                        ) : null}
                        <a
                            href="/anmelden/einrichten"
                            className={buttonClasses({
                                variant: 'outline',
                                className: 'w-fit',
                            })}
                        >
                            Jetzt einrichten
                        </a>
                    </>
                )}
            </Section>
            <Section
                title="Passkeys"
                description="Mit einem Passkey melden Sie sich ohne Passwort und Code an, zum Beispiel mit Fingerabdruck, Gesicht oder PIN des Geräts. Bitte nur auf dem eigenen Gerät einrichten, nicht auf einem, das mehrere Personen nutzen."
            >
                {passkeys ? (
                    <PasskeyList passkeys={passkeys} />
                ) : (
                    <p>
                        Zuerst den zweiten Faktor einrichten: Die
                        Authenticator-App bleibt der zweite Weg, wenn das Gerät
                        fehlt.
                    </p>
                )}
            </Section>
            <Section title="Passwort ändern">
                <PasswordForm />
            </Section>
            <Section
                title="Meine Daten"
                description="Ihr Pensum, Ihre Umfrage sowie freigegebene Gespräche und Dossiereinträge als Datei, mit dem Verlauf der Änderungen. Wer Einsicht genommen hat, sagt Ihnen die Administration. Bitte die Datei sicher aufbewahren."
            >
                <a
                    href="/api/v1/me/export"
                    download="eduksx-staffing-meine-daten.json"
                    className={buttonClasses({
                        variant: 'outline',
                        className: 'w-fit',
                    })}
                >
                    Daten herunterladen
                </a>
            </Section>
        </AppLayout>
    );
}

function PasswordForm() {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put('/konto/passwort', { onFinish: () => form.reset() });
    };
    const field = (
        name: 'current_password' | 'password' | 'password_confirmation',
        label: string,
        autoComplete: string,
    ) => (
        <Field label={label} error={form.errors[name]} required>
            <Input
                type="password"
                autoComplete={autoComplete}
                value={form.data[name]}
                onChange={(e) => form.setData(name, e.target.value)}
            />
        </Field>
    );

    return (
        <form
            onSubmit={submit}
            noValidate
            className="flex max-w-md flex-col gap-4"
        >
            {field(
                'current_password',
                'Bisheriges Passwort',
                'current-password',
            )}
            {field('password', 'Neues Passwort', 'new-password')}
            {field(
                'password_confirmation',
                'Neues Passwort wiederholen',
                'new-password',
            )}
            <Button type="submit" className="w-fit" loading={form.processing}>
                Passwort ändern
            </Button>
        </form>
    );
}
