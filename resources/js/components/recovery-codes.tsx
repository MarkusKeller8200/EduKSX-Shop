import { Alert, Button } from '@eduksx/ui';

/** Neue Wiederherstellungscodes: Der Server zeigt sie nur dieses eine Mal. */
export default function RecoveryCodes({ codes }: { codes: string[] }) {
    return (
        <section className="flex flex-col gap-4" aria-labelledby="codes">
            <h2 id="codes" className="text-lg font-semibold">
                Ihre Wiederherstellungscodes
            </h2>
            <Alert variant="warning" title="Jetzt aufbewahren" announce>
                Diese Codes erscheinen nur einmal. Mit einem davon richten Sie
                einen neuen Passkey ein, wenn Ihr Gerät verloren geht. Drucken
                Sie sie aus oder legen Sie sie in Ihren Passwortmanager.
            </Alert>
            <ul className="grid grid-cols-2 gap-2 font-mono">
                {codes.map((code) => (
                    <li
                        key={code}
                        className="rounded-md border border-border px-3 py-2"
                    >
                        {code}
                    </li>
                ))}
            </ul>
            <Button
                variant="outline"
                className="self-start print:hidden"
                onClick={() => window.print()}
            >
                Codes drucken
            </Button>
        </section>
    );
}
