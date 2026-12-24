import { Button } from '@eduksx/ui';
import PasskeyError from '@/components/passkey-error';
import InfoLayout from '@/layouts/info-layout';
import { requestPasskey } from '@/lib/passkey';
import { useAction } from '@/lib/use-action';

export default function LoginPage() {
    const { error, running, run } = useAction();
    const signIn = (): void =>
        run(async () => {
            const { redirect } = await requestPasskey<{ redirect: string }>(
                '/anmelden/optionen',
                '/anmelden',
            );
            window.location.assign(redirect);
        });

    return (
        <InfoLayout
            title="Anmelden"
            lead="Sie melden sich mit Ihrem Passkey an: mit Fingerabdruck, Gesicht oder PIN Ihres Geräts oder mit einem Sicherheitsschlüssel."
        >
            <PasskeyError message={error} />
            <Button
                size="lg"
                className="self-start"
                loading={running}
                onClick={signIn}
            >
                Mit Passkey anmelden
            </Button>
            <div className="flex max-w-prose flex-col gap-2 text-sm text-muted-foreground">
                <p>
                    An einem geteilten Gerät: Wählen Sie im Fenster des Browsers
                    «Anderes Gerät» und scannen Sie den Code mit Ihrem Telefon.
                </p>
                <p>
                    Noch kein Konto oder Gerät verloren? Die Administration
                    Ihrer Schule gibt Ihnen einen Link zum Einrichten.
                </p>
            </div>
        </InfoLayout>
    );
}
