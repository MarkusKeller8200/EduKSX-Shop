import { Button, Field, Input } from '@eduksx/ui';
import { type FormEvent, useState } from 'react';
import PasskeyError from '@/components/passkey-error';
import { createPasskey } from '@/lib/passkey';
import { useAction } from '@/lib/use-action';

/** Bezeichnung wählen und den Passkey auf dem Gerät anlegen. */
export default function PasskeyForm<T>({
    optionsUrl,
    storeUrl,
    onDone,
}: {
    optionsUrl: string;
    storeUrl: string;
    onDone: (result: T) => void;
}) {
    const [label, setLabel] = useState('');
    const { error, running, run } = useAction();
    const send = (event: FormEvent): void => {
        event.preventDefault();
        run(async () =>
            onDone(
                await createPasskey<T>(
                    optionsUrl,
                    storeUrl,
                    label.trim() || 'Mein Gerät',
                ),
            ),
        );
    };

    return (
        <form onSubmit={send} className="flex flex-col gap-4" noValidate>
            <PasskeyError message={error} />
            <Field
                label="Bezeichnung"
                hint="Damit Sie das Gerät später erkennen, zum Beispiel «Schulnotebook». Keine Namen von Personen."
            >
                <Input
                    maxLength={40}
                    autoComplete="off"
                    value={label}
                    onChange={(e) => setLabel(e.target.value)}
                />
            </Field>
            <Button type="submit" className="self-start" loading={running}>
                Passkey einrichten
            </Button>
        </form>
    );
}
