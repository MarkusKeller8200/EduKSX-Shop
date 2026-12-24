import { Alert } from '@eduksx/ui';
import { passkeysAvailable } from '@/lib/passkey';

/** Meldung eines gescheiterten Ablaufs; sagt auch, wenn der Browser keine Passkeys kann. */
export default function PasskeyError({ message }: { message: string | null }) {
    if (!passkeysAvailable()) {
        return (
            <Alert variant="warning" title="Dieser Browser ist zu alt">
                Er kann keine Passkeys. Bitte aktualisieren Sie den Browser oder
                nehmen Sie einen anderen.
            </Alert>
        );
    }

    return message ? (
        <Alert variant="destructive" announce>
            {message}
        </Alert>
    ) : null;
}
