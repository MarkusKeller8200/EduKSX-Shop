import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    Field,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Textarea,
} from '@eduksx/ui';
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';
import { chf } from '@/lib/format';

type Item = {
    id: string;
    name: string;
    quantity: number;
    unit_price_cents: number;
    is_free_request: boolean;
    is_open: boolean;
    lock_version: number;
};

type Props = {
    order: {
        id: string;
        number: string;
        delivery: string | null;
        total_cents: number;
        is_complete: boolean;
    };
    items: Item[];
    vatCodes: Option[];
};

export default function RequestPage({ order, items, vatCodes }: Props) {
    const [editing, setEditing] = useState<Item | null>(null);
    const [isAsking, setIsAsking] = useState(false);
    const url = `/einkauf/wuensche/${order.id}`;

    return (
        <AppLayout
            title={`Bestellung ${order.number}`}
            lead={`Lieferort ${order.delivery}. Ergänzen Sie jeden freien Wunsch.`}
        >
            <Table scrollLabel="Positionen">
                <TableHeader>
                    <TableRow>
                        <TableHead>Artikel</TableHead>
                        <TableHead className="text-right">Menge</TableHead>
                        <TableHead className="text-right">
                            Preis je Stück
                        </TableHead>
                        <TableHead>Stand</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {items.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell>{item.name}</TableCell>
                            <TableCell className="text-right tabular-nums">
                                {item.quantity}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {chf(item.unit_price_cents)}
                            </TableCell>
                            <TableCell>
                                {item.is_free_request ? (
                                    <Badge
                                        variant={
                                            item.is_open ? 'warning' : 'success'
                                        }
                                    >
                                        {item.is_open
                                            ? 'Preis geschätzt'
                                            : 'Ergänzt'}
                                    </Badge>
                                ) : (
                                    'Aus dem Katalog'
                                )}
                            </TableCell>
                            <TableCell>
                                {item.is_free_request ? (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`${item.name} ergänzen`}
                                        onClick={() => setEditing(item)}
                                    >
                                        Ergänzen
                                    </Button>
                                ) : null}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <p className="text-lg font-semibold tabular-nums">
                Total {chf(order.total_cents)} inkl. MWST
            </p>
            {order.is_complete ? null : (
                <p id="hinweis">
                    Weitergeben können Sie, sobald alle Wünsche ergänzt sind.
                </p>
            )}
            <div className="flex flex-wrap gap-2">
                <Button
                    disabled={!order.is_complete}
                    aria-describedby={order.is_complete ? undefined : 'hinweis'}
                    onClick={() => router.post(`${url}/weitergeben`)}
                >
                    Zur Freigabe weitergeben
                </Button>
                <Button variant="outline" onClick={() => setIsAsking(true)}>
                    Rückfrage stellen
                </Button>
            </div>
            {editing ? (
                <FormDialog
                    title="Wunsch ergänzen"
                    description="Diese Angaben sieht, wer bestellt und wer freigibt."
                    url={`${url}/positionen`}
                    id={editing.id}
                    onClose={() => setEditing(null)}
                    initial={{
                        name: editing.name,
                        price: (editing.unit_price_cents / 100).toFixed(2),
                        vat_code: vatCodes[0]?.value ?? '',
                        lock_version: editing.lock_version,
                    }}
                >
                    {({ data, errors, set }) => (
                        <>
                            <Field
                                label="Artikel"
                                hint="Marke und Modell. Keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf."
                                error={errors.name}
                                required
                            >
                                <Input
                                    maxLength={200}
                                    value={data.name}
                                    onChange={(e) =>
                                        set('name', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Preis je Stück in CHF, inkl. MWST"
                                error={errors.price}
                                required
                            >
                                <Input
                                    inputMode="decimal"
                                    value={data.price}
                                    onChange={(e) =>
                                        set('price', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="MWST"
                                error={errors.vat_code}
                                required
                            >
                                <NativeSelect
                                    value={data.vat_code}
                                    onChange={(e) =>
                                        set('vat_code', e.target.value)
                                    }
                                >
                                    <Options items={vatCodes} />
                                </NativeSelect>
                            </Field>
                        </>
                    )}
                </FormDialog>
            ) : null}
            {isAsking ? (
                <FormDialog
                    title="Rückfrage stellen"
                    description="Die Bestellung geht zurück und kann angepasst werden."
                    url={`${url}/rueckfrage`}
                    saveLabel="Zurückgeben"
                    onClose={() => setIsAsking(false)}
                    initial={{ reason: '' }}
                >
                    {({ data, errors, set }) => (
                        <Field
                            label="Was möchten Sie wissen?"
                            hint="Keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf."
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
            ) : null}
        </AppLayout>
    );
}
