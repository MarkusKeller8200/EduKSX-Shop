import { Button } from '@eduksx/ui';
import PasskeyError from '@/components/passkey-error';
import InfoLayout from '@/layouts/info-layout';
import { requestPasskey } from '@/lib/passkey';
import { useAction } from '@/lib/use-action';

export default function ConfirmPage() {
    const { error, running, run } = useAction();
    const confirm = (): void =>
        run(async () => {
            const { redirect } = await requestPasskey<{ redirect: string }>(
                '/bestaetigen/optionen',
                '/bestaetigen',
            );
            window.location.assign(redirect);
        });

    return (
        <InfoLayout
            title="Bitte bestätigen"
            lead="Diese Änderung ist heikel. Bestätigen Sie mit Ihrem Passkey, dass Sie es sind. Danach führen Sie die Änderung nochmals aus."
        >
            <PasskeyError message={error} />
            <Button
                size="lg"
                className="self-start"
                loading={running}
                onClick={confirm}
            >
                Mit Passkey bestätigen
            </Button>
        </InfoLayout>
    );
}
