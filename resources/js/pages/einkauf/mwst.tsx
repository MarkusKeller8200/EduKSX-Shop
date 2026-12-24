import {
    Button,
    Field,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plus } from '@eduksx/ui/lucide';
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';
import { day, percent } from '@/lib/format';

type Rate = {
    id: string;
    label: string;
    rate_basis_points: number;
    valid_from: string;
    valid_until: string | null;
    lock_version: number;
};

export default function VatRatesPage({
    rates,
    codes,
}: {
    rates: Rate[];
    codes: Option[];
}) {
    const [editing, setEditing] = useState<Rate | 'new' | null>(null);

    return (
        <AppLayout
            title="MWST-Sätze"
            lead="Preise im Katalog sind inkl. MWST. Hier steht, welcher Satz ab wann gilt."
        >
            <Button
                className="self-start"
                icon={<Plus />}
                onClick={() => setEditing('new')}
            >
                Neuen Satz anlegen
            </Button>
            <Table scrollLabel="MWST-Sätze">
                <TableHeader>
                    <TableRow>
                        <TableHead>Art</TableHead>
                        <TableHead numeric>Satz</TableHead>
                        <TableHead>Gültig ab</TableHead>
                        <TableHead>Gültig bis</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rates.length === 0 ? (
                        <TableEmpty colSpan={5}>Noch keine Sätze.</TableEmpty>
                    ) : null}
                    {rates.map((rate) => (
                        <TableRow key={rate.id}>
                            <TableCell>{rate.label}</TableCell>
                            <TableCell numeric>
                                {percent(rate.rate_basis_points)}
                            </TableCell>
                            <TableCell>{day(rate.valid_from)}</TableCell>
                            <TableCell>
                                {rate.valid_until
                                    ? day(rate.valid_until)
                                    : 'bis auf Weiteres'}
                            </TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`${rate.label} ab ${day(rate.valid_from)} berichtigen`}
                                    onClick={() => setEditing(rate)}
                                >
                                    Berichtigen
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {editing ? (
                <RateDialog
                    rate={editing === 'new' ? undefined : editing}
                    codes={codes}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function RateDialog({
    rate,
    codes,
    onClose,
}: {
    rate?: Rate;
    codes: Option[];
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={
                rate
                    ? `${rate.label} ab ${day(rate.valid_from)} berichtigen`
                    : 'Neuen Satz anlegen'
            }
            description={
                rate
                    ? 'Nur für Tippfehler. Ändert der Bund den Satz, legen Sie einen neuen an.'
                    : 'Der bisherige Satz endet am Tag davor.'
            }
            url="/einkauf/mwst"
            id={rate?.id}
            onClose={onClose}
            initial={{
                code: codes[0]?.value ?? '',
                rate: rate ? String(rate.rate_basis_points / 100) : '',
                valid_from: '',
                lock_version: rate?.lock_version ?? 0,
            }}
        >
            {({ data, errors, set }) => (
                <>
                    {rate ? null : (
                        <Field label="Art" error={errors.code} required>
                            <NativeSelect
                                value={data.code}
                                onChange={(e) => set('code', e.target.value)}
                            >
                                <Options items={codes} />
                            </NativeSelect>
                        </Field>
                    )}
                    <Field
                        label="Satz in Prozent"
                        hint="Zum Beispiel 8.1"
                        error={errors.rate}
                        required
                    >
                        <Input
                            inputMode="decimal"
                            maxLength={6}
                            value={data.rate}
                            onChange={(e) => set('rate', e.target.value)}
                        />
                    </Field>
                    {rate ? null : (
                        <Field
                            label="Gültig ab"
                            error={errors.valid_from}
                            required
                        >
                            <Input
                                type="date"
                                value={data.valid_from}
                                onChange={(e) =>
                                    set('valid_from', e.target.value)
                                }
                            />
                        </Field>
                    )}
                </>
            )}
        </FormDialog>
    );
}
