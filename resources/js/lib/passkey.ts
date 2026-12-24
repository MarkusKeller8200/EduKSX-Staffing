/** Passkeys im Browser: Aufgabe des Servers dem Gerät geben, Antwort als JSON zurückgeben. */

export const supportsPasskeys = (): boolean =>
    typeof window !== 'undefined' &&
    typeof window.PublicKeyCredential === 'function' &&
    typeof PublicKeyCredential.parseRequestOptionsFromJSON === 'function';

/** Bricht die Person ab, ist das kein Fehler: dann kommt null zurück. */
async function ask(
    step: () => Promise<Credential | null>,
): Promise<string | null> {
    try {
        const credential = await step();

        return credential === null
            ? null
            : JSON.stringify((credential as PublicKeyCredential).toJSON());
    } catch (cause) {
        const name = cause instanceof DOMException ? cause.name : '';
        if (name === 'NotAllowedError' || name === 'AbortError') {
            return null;
        }
        throw new Error(
            name === 'InvalidStateError'
                ? 'Auf diesem Gerät ist schon ein Passkey für dieses Konto eingerichtet.'
                : 'Der Passkey konnte auf diesem Gerät nicht verwendet werden.',
            { cause },
        );
    }
}

export const readPasskey = (
    options: PublicKeyCredentialRequestOptionsJSON,
): Promise<string | null> =>
    ask(() =>
        navigator.credentials.get({
            publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(options),
        }),
    );

export const createPasskey = (
    options: PublicKeyCredentialCreationOptionsJSON,
): Promise<string | null> =>
    ask(() =>
        navigator.credentials.create({
            publicKey:
                PublicKeyCredential.parseCreationOptionsFromJSON(options),
        }),
    );

/** Aufgabe zum Anmelden; ohne Sitzung, darum mit dem Token aus dem Cookie statt über die API. */
export async function loginOptions(): Promise<PublicKeyCredentialRequestOptionsJSON> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1];
    const response = await fetch('/anmelden/passkey/optionen', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
        },
    });
    if (!response.ok) {
        throw new Error(
            response.status === 429
                ? 'Zu viele Versuche. Bitte in einer Minute nochmals versuchen.'
                : 'Die Anfrage ist abgelaufen. Bitte die Seite neu laden.',
        );
    }

    return (await response.json()) as PublicKeyCredentialRequestOptionsJSON;
}

export const messageOf = (cause: unknown): string =>
    cause instanceof Error
        ? cause.message
        : 'Das hat nicht geklappt. Bitte nochmals versuchen.';
