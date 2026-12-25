import { Field, Textarea } from '@eduksx/ui';
import FormDialog from '@/components/form-dialog';

/** Nicht Geliefertes einer Position stornieren; der Grund ist Pflicht. */
export default function CancelDialog({
    itemId,
    name,
    quantity,
    onClose,
}: {
    itemId: string;
    name: string;
    quantity: number;
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={`${name} stornieren`}
            description={`${quantity} Stück werden nicht mehr geliefert. Das lässt sich nicht rückgängig machen. Den Lieferanten informieren Sie selbst.`}
            url={`/einkauf/bestellungen/positionen/${itemId}/stornieren`}
            saveLabel="Stornieren"
            onClose={onClose}
            initial={{ reason: '' }}
        >
            {({ data, errors, set }) => (
                <Field
                    label="Grund"
                    hint="Das liest auch, wer bestellt oder freigegeben hat. Keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf."
                    error={errors.reason}
                    required
                >
                    <Textarea
                        maxLength={500}
                        value={data.reason}
                        onChange={(e) => set('reason', e.target.value)}
                    />
                </Field>
            )}
        </FormDialog>
    );
}
