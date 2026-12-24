import { useState } from 'react';

/** Ablauf mit dem Gerät: läuft, fertig oder mit einer Meldung gescheitert. */
export function useAction(): {
    error: string | null;
    running: boolean;
    run: (action: () => Promise<void>) => void;
} {
    const [error, setError] = useState<string | null>(null);
    const [running, setRunning] = useState(false);

    const run = (action: () => Promise<void>): void => {
        setError(null);
        setRunning(true);
        action()
            .catch((cause: unknown) =>
                setError(
                    cause instanceof Error
                        ? cause.message
                        : 'Das hat nicht geklappt. Bitte nochmals versuchen.',
                ),
            )
            .finally(() => setRunning(false));
    };

    return { error, running, run };
}
