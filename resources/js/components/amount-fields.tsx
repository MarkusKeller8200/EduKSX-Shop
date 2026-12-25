import { Checkbox, Field, Input } from '@eduksx/ui';
import type { DialogForm } from '@/components/form-dialog';

export type AmountValues = {
    quantity: string;
    is_per_pupil: boolean;
    per_pupil: string;
    spare_quantity: string;
};

type Amount = {
    quantity: number;
    per_pupil: number | null;
    spare_quantity: number | null;
};

/** Startwerte der Felder, für eine neue oder eine bestehende Position. */
export const amountValues = (item?: Amount): AmountValues => ({
    quantity: String(item?.quantity ?? 1),
    is_per_pupil: (item?.per_pupil ?? null) !== null,
    per_pupil: String(item?.per_pupil ?? 1),
    spare_quantity: String(item?.spare_quantity ?? 0),
});

/** Feste Menge oder, bei einer Klassenbestellung, Stück je Kind mit Reserve. */
export function AmountFields<
    T extends AmountValues & Record<string, string | number | boolean>,
>({ form, pupilCount }: { form: DialogForm<T>; pupilCount: number | null }) {
    const { data, errors } = form;
    const set = form.set as <K extends keyof AmountValues>(
        key: K,
        value: AmountValues[K],
    ) => void;
    const isPerPupil = data.is_per_pupil && pupilCount !== null;
    const total =
        Number(data.per_pupil) * (pupilCount ?? 0) +
        Number(data.spare_quantity);

    return (
        <>
            {pupilCount === null ? null : (
                <Checkbox
                    label={`Je Kind rechnen, für ${pupilCount} Kinder`}
                    checked={data.is_per_pupil}
                    onChange={(e) => set('is_per_pupil', e.target.checked)}
                />
            )}
            {errors.is_per_pupil ? (
                <p role="alert">{errors.is_per_pupil}</p>
            ) : null}
            {isPerPupil ? (
                <>
                    <Field
                        label="Stück je Kind"
                        error={errors.per_pupil}
                        required
                    >
                        <Input
                            type="number"
                            min={1}
                            max={100}
                            value={data.per_pupil}
                            onChange={(e) => set('per_pupil', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Reserve"
                        hint="Zusätzliche Stück, zum Beispiel als Ersatz."
                        error={errors.spare_quantity}
                        required
                    >
                        <Input
                            type="number"
                            min={0}
                            max={1000}
                            value={data.spare_quantity}
                            onChange={(e) =>
                                set('spare_quantity', e.target.value)
                            }
                        />
                    </Field>
                    <p role="status">Das ergibt {total} Stück.</p>
                </>
            ) : (
                <Field label="Menge" error={errors.quantity} required>
                    <Input
                        type="number"
                        min={1}
                        max={10000}
                        value={data.quantity}
                        onChange={(e) => set('quantity', e.target.value)}
                    />
                </Field>
            )}
        </>
    );
}
