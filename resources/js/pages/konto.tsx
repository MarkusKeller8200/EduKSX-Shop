import { router, usePage } from '@inertiajs/react';
import { Alert, Button, DeleteButton } from '@eduksx/ui';
import { useState } from 'react';
import PasskeyError from '@/components/passkey-error';
import PasskeyForm from '@/components/passkey-form';
import PasswordFields from '@/components/password-fields';
import RecoveryCodes from '@/components/recovery-codes';
import InfoLayout from '@/layouts/info-layout';
import { postJson } from '@/lib/passkey';
import { useAction } from '@/lib/use-action';
import type { SharedProps } from '@/types/shared';

type Passkey = {
    id: string;
    label: string;
    synced: boolean;
    created_on: string;
    last_used_on: string | null;
};

const day = (value: string): string => value.split('-').reverse().join('.');

export default function AccountPage({
    account,
    passkeys,
    codes,
    minimum,
}: {
    account: { name: string; email: string; role: string };
    passkeys: Passkey[];
    codes: number;
    minimum: number;
}) {
    const { errors } = usePage<SharedProps>().props;
    const [newCodes, setNewCodes] = useState<string[] | null>(null);
    const { error, running, run } = useAction();

    return (
        <InfoLayout
            title="Mein Konto"
            lead={`${account.name}, ${account.email}. Rolle: ${account.role}.`}
        >
            <section className="flex max-w-2xl flex-col gap-4">
                <h2 className="text-lg font-semibold">Passkeys</h2>
                {errors.passkey ? (
                    <Alert variant="destructive" announce>
                        {errors.passkey}
                    </Alert>
                ) : null}
                {passkeys.length === 1 ? (
                    <Alert variant="info" title="Ein zweiter Passkey hilft">
                        Richten Sie einen weiteren auf einem anderen Gerät ein.
                        Dann kommen Sie auch hinein, wenn eines verloren geht.
                    </Alert>
                ) : null}
                <ul className="flex flex-col divide-y divide-border rounded-md border border-border">
                    {passkeys.map((passkey) => (
                        <li
                            key={passkey.id}
                            className="flex flex-wrap items-center justify-between gap-3 p-3"
                        >
                            <div>
                                <p className="font-medium">{passkey.label}</p>
                                <p className="text-sm text-muted-foreground">
                                    Eingerichtet am {day(passkey.created_on)}
                                    {passkey.last_used_on
                                        ? `, zuletzt benutzt am ${day(passkey.last_used_on)}`
                                        : ''}
                                    {passkey.synced
                                        ? ', wird zwischen Geräten abgeglichen'
                                        : ''}
                                </p>
                            </div>
                            {passkeys.length > 1 ? (
                                <DeleteButton
                                    itemName={passkey.label}
                                    itemKind="Passkey"
                                    consequence="Mit diesem Passkey können Sie sich danach nicht mehr anmelden."
                                    size="sm"
                                    onDelete={() =>
                                        router.delete(
                                            `/konto/passkeys/${passkey.id}`,
                                            { preserveScroll: true },
                                        )
                                    }
                                />
                            ) : null}
                        </li>
                    ))}
                </ul>
                <PasskeyForm<{ redirect: string }>
                    optionsUrl="/konto/passkeys/optionen"
                    storeUrl="/konto/passkeys"
                    onDone={() => router.reload()}
                />
            </section>

            <section className="flex max-w-2xl flex-col gap-4">
                {newCodes ? (
                    <RecoveryCodes codes={newCodes} />
                ) : (
                    <>
                        <h2 className="text-lg font-semibold">
                            Wiederherstellungscodes
                        </h2>
                        <p>
                            Noch {codes} von 8 Codes sind gültig. Neue Codes
                            ersetzen alle bisherigen.
                        </p>
                        <PasskeyError message={error} />
                        <Button
                            variant="outline"
                            className="self-start"
                            loading={running}
                            onClick={() =>
                                run(async () => {
                                    const result = await postJson<{
                                        codes: string[];
                                    }>('/konto/codes');
                                    setNewCodes(result.codes);
                                })
                            }
                        >
                            Neue Codes erstellen
                        </Button>
                    </>
                )}
            </section>

            <section className="flex max-w-2xl flex-col gap-4">
                <h2 className="text-lg font-semibold">Passwort</h2>
                <p>
                    Das Passwort brauchen Sie nur, um nach einem Verlust einen
                    neuen Passkey einzurichten.
                </p>
                <PasswordFields
                    url="/konto/passwort"
                    method="put"
                    minimum={minimum}
                    account={account.email}
                    submit="Passwort ändern"
                />
            </section>
        </InfoLayout>
    );
}
