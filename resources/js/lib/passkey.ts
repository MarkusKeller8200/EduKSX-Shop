const NOT_COMPLETED =
    'Das wurde abgebrochen oder hat zu lange gedauert. Bitte nochmals versuchen.';

export const passkeysAvailable = (): boolean =>
    typeof window !== 'undefined' &&
    typeof window.PublicKeyCredential === 'function' &&
    typeof PublicKeyCredential.parseRequestOptionsFromJSON === 'function';

function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? '');
}

/** JSON an den eigenen Server; ohne frische Bestätigung (423) zuerst zur Bestätigung. */
export async function postJson<T>(url: string, body: unknown = {}): Promise<T> {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(body),
    });
    if (response.status === 423) {
        window.location.assign('/bestaetigen');

        return new Promise(() => {});
    }
    const data = (await response.json().catch(() => ({}))) as {
        message?: string;
    };
    if (response.ok) {
        return data as T;
    }
    if (response.status === 422 && data.message) {
        throw new Error(data.message);
    }
    if (response.status === 429) {
        throw new Error('Zu viele Versuche. Bitte einen Moment warten.');
    }
    throw new Error(
        'Die Seite war zu lange offen. Bitte laden Sie sie neu und versuchen Sie es nochmals.',
    );
}

/** Der Browser meldet Abbruch und Zeitüberschreitung gleich; einen vorhandenen Passkey als InvalidStateError. */
async function ask(
    ceremony: () => Promise<Credential | null>,
): Promise<unknown> {
    let credential: Credential | null;
    try {
        credential = await ceremony();
    } catch (error) {
        throw new Error(
            error instanceof DOMException && error.name === 'InvalidStateError'
                ? 'Auf diesem Gerät ist für Ihr Konto schon ein Passkey eingerichtet.'
                : NOT_COMPLETED,
            { cause: error },
        );
    }
    if (!(credential instanceof PublicKeyCredential)) {
        throw new Error(NOT_COMPLETED);
    }

    return credential.toJSON();
}

/** Passkey anlegen: Optionen vom Server, Gerät fragen, Antwort zurück an den Server. */
export async function createPasskey<T>(
    optionsUrl: string,
    storeUrl: string,
    label: string,
): Promise<T> {
    const options =
        await postJson<PublicKeyCredentialCreationOptionsJSON>(optionsUrl);
    const credential = await ask(() =>
        navigator.credentials.create({
            publicKey:
                PublicKeyCredential.parseCreationOptionsFromJSON(options),
        }),
    );

    return postJson<T>(storeUrl, { credential, label });
}

/** Passkey benutzen: für die Anmeldung oder die Bestätigung. */
export async function requestPasskey<T>(
    optionsUrl: string,
    storeUrl: string,
): Promise<T> {
    const options =
        await postJson<PublicKeyCredentialRequestOptionsJSON>(optionsUrl);
    const credential = await ask(() =>
        navigator.credentials.get({
            publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(options),
        }),
    );

    return postJson<T>(storeUrl, { credential });
}
