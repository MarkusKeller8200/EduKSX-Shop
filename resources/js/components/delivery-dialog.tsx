import { Alert, Field, Input } from '@eduksx/ui';
import FormDialog from '@/components/form-dialog';

type Line = { id: string; name: string; open: number };

/** Gelieferte Mengen abhaken, ganz oder in Teilen; vorgeschlagen ist alles, was noch offen ist. */
export default function DeliveryDialog({
    url,
    lines,
    today,
    onClose,
}: {
    url: string;
    lines: Line[];
    today: string;
    onClose: () => void;
}) {
    const initial: Record<string, string> = { received_on: today };
    for (const { id, open } of lines) {
        initial[id] = String(open);
    }

    return (
        <FormDialog
            title="Lieferung bestätigen"
            description="Tragen Sie ein, was heute da ist. Der Rest bleibt offen."
            url={url}
            saveLabel="Bestätigen"
            onClose={onClose}
            initial={initial}
            transform={({ received_on, ...quantities }) => ({
                received_on,
                quantities,
            })}
        >
            {({ data, errors, set }) => (
                <>
                    {errors.quantities ? (
                        <Alert variant="destructive" announce>
                            {errors.quantities}
                        </Alert>
                    ) : null}
                    {lines.map(({ id, name, open }) => (
                        <Field
                            key={id}
                            label={name}
                            hint={`${open} Stück offen`}
                            error={errors[`quantities.${id}`]}
                        >
                            <Input
                                type="number"
                                min={0}
                                max={open}
                                value={data[id]}
                                onChange={(e) => set(id, e.target.value)}
                            />
                        </Field>
                    ))}
                    <Field
                        label="Geliefert am"
                        error={errors.received_on}
                        required
                    >
                        <Input
                            type="date"
                            max={today}
                            value={data.received_on}
                            onChange={(e) => set('received_on', e.target.value)}
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}
