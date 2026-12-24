import { useForm } from '@inertiajs/react';
import { Button, Field, Input, buttonClasses } from '@eduksx/ui';
import { type FormEvent, useState } from 'react';
import PasskeyForm from '@/components/passkey-form';
import PasswordFields from '@/components/password-fields';
import RecoveryCodes from '@/components/recovery-codes';
import InfoLayout from '@/layouts/info-layout';

type Step = 'recovery_code' | 'proof' | 'password' | 'passkey';

function ProofForm({ step }: { step: 'recovery_code' | 'proof' }) {
    const form = useForm({ proof: '' });
    const send = (event: FormEvent): void => {
        event.preventDefault();
        form.post('/einrichten/nachweis', { onFinish: () => form.reset() });
    };
    const isCode = step === 'recovery_code';

    return (
        <form onSubmit={send} className="flex flex-col gap-4" noValidate>
            <Field
                label={isCode ? 'Wiederherstellungscode' : 'Passwort oder Code'}
                hint={
                    isCode
                        ? 'Einer der acht Codes, die Sie beim Einrichten aufbewahrt haben.'
                        : 'Ihr Passwort oder der Code, den Ihnen die Administration persönlich gegeben hat.'
                }
                error={form.errors.proof}
                required
            >
                <Input
                    type={isCode ? 'text' : 'password'}
                    autoComplete={isCode ? 'off' : 'current-password'}
                    value={form.data.proof}
                    onChange={(e) => form.setData('proof', e.target.value)}
                />
            </Field>
            <Button
                type="submit"
                className="self-start"
                loading={form.processing}
            >
                Weiter
            </Button>
        </form>
    );
}

const LEADS: Record<Step, string> = {
    recovery_code:
        'Der Link allein genügt nicht. Bestätigen Sie zuerst mit einem Wiederherstellungscode.',
    proof: 'Der Link allein genügt nicht. Bestätigen Sie zuerst, dass Sie es sind.',
    password:
        'Zuerst ein Passwort als Rückfall. Sie brauchen es nur, wenn Sie später einen neuen Passkey einrichten müssen; anmelden können Sie sich damit nicht.',
    passkey:
        'Jetzt richten Sie Ihren Passkey ein. Danach melden Sie sich mit Fingerabdruck, Gesicht oder PIN Ihres Geräts an.',
};

export default function SetupPage({
    account,
    step,
    minimum,
}: {
    account: string;
    step: Step;
    minimum: number;
}) {
    const [codes, setCodes] = useState<string[] | null>(null);

    if (codes) {
        return (
            <InfoLayout
                title="Passkey ist eingerichtet"
                lead="Bewahren Sie noch die Codes auf, dann melden Sie sich an."
            >
                <RecoveryCodes codes={codes} />
                <p className="print:hidden">
                    <a href="/anmelden" className={buttonClasses({})}>
                        Codes aufbewahrt, weiter zur Anmeldung
                    </a>
                </p>
            </InfoLayout>
        );
    }

    return (
        <InfoLayout title="Zugang einrichten" lead={LEADS[step]}>
            <p>
                Konto: <strong>{account}</strong>
            </p>
            {step === 'recovery_code' || step === 'proof' ? (
                <ProofForm step={step} />
            ) : null}
            {step === 'password' ? (
                <PasswordFields
                    url="/einrichten/passwort"
                    method="post"
                    minimum={minimum}
                    account={account}
                    submit="Passwort speichern"
                />
            ) : null}
            {step === 'passkey' ? (
                <>
                    <ul className="flex max-w-prose list-disc flex-col gap-2 pl-5 text-sm text-muted-foreground">
                        <li>
                            Fingerabdruck und Gesicht bleiben auf Ihrem Gerät.
                            Der Shop erfährt nur, dass das Gerät Sie geprüft
                            hat.
                        </li>
                        <li>
                            Manche Geräte gleichen Passkeys über Apple, Google
                            oder Microsoft ab. Dann liegt der Passkey auch dort.
                        </li>
                        <li>
                            Richten Sie ihn nur auf einem Gerät ein, das Sie
                            allein benutzen. Ohne eigenes Gerät gibt Ihnen die
                            Schule einen Sicherheitsschlüssel.
                        </li>
                    </ul>
                    <PasskeyForm<{ codes: string[] }>
                        optionsUrl="/einrichten/optionen"
                        storeUrl="/einrichten/passkey"
                        onDone={(result) => setCodes(result.codes)}
                    />
                </>
            ) : null}
        </InfoLayout>
    );
}
