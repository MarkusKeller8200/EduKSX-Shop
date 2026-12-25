import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    Button,
    Checkbox,
    Field,
    Input,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { FormEvent } from 'react';
import { useState } from 'react';
import SupplierFacts, { type SupplierInfo } from '@/components/supplier-facts';
import AppLayout from '@/layouts/app-layout';
import { chf } from '@/lib/format';

type Item = {
    id: string;
    order_id: string;
    order_number: string;
    name: string;
    article_number: string | null;
    delivery: string | null;
    quantity: number;
    unit_price_cents: number;
};

type Order = {
    id: string;
    number: string;
    approved_cents: number;
    extra_cents: number;
    is_untouched: boolean;
};

type Props = {
    supplier: SupplierInfo & { id: string };
    items: Item[];
    orders: Order[];
    limits: { percent: number; cents: number; tender_cents: number };
    yearCents: number;
    today: string;
};

/** «1'299.90» in Rappen; geprüft wird auf dem Server, hier nur für die Summen. */
const cents = (text: string): number =>
    Math.round(Number(text.replace(/['’\s]/g, '').replace(',', '.')) * 100) ||
    0;

export default function NewPurchasePage(props: Props) {
    const { supplier, items, limits, yearCents, today } = props;
    const [picked, setPicked] = useState<string[]>(items.map(({ id }) => id));
    const [prices, setPrices] = useState<Record<string, string>>(
        Object.fromEntries(
            items.map(({ id, unit_price_cents }) => [
                id,
                (unit_price_cents / 100).toFixed(2),
            ]),
        ),
    );
    const form = useForm({
        supplier_id: supplier.id,
        ordered_on: today,
        supplier_reference: '',
    });
    const errors: Partial<Record<string, string>> = form.errors;
    const chosen = items.filter(({ id }) => picked.includes(id));
    const total = chosen.reduce(
        (sum, { id, quantity }) => sum + quantity * cents(prices[id]),
        0,
    );
    const pricesOf = (list: Item[]): Record<string, string> =>
        Object.fromEntries(list.map(({ id }) => [id, prices[id]]));
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.transform((data) => ({ ...data, prices: pricesOf(chosen) }));
        form.post('/einkauf/bestellungen');
    };

    return (
        <AppLayout
            title={`Bestellen bei ${supplier.name}`}
            lead="Prüfen Sie Mengen und Preise. Bestellen Sie danach im Webshop des Lieferanten oder mit dem PDF."
        >
            <SupplierFacts supplier={supplier} />
            {yearCents + total >= limits.tender_cents ? (
                <TenderHint cents={yearCents + total} />
            ) : null}
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                {(errors.items ?? errors.prices) ? (
                    <Alert variant="destructive" announce>
                        {errors.items ?? errors.prices}
                    </Alert>
                ) : null}
                <Table scrollLabel="Offene Positionen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Artikel</TableHead>
                            <TableHead>Bestellung</TableHead>
                            <TableHead>Lieferort</TableHead>
                            <TableHead numeric>Menge</TableHead>
                            <TableHead>Preis je Stück, inkl. MWST</TableHead>
                            <TableHead numeric>Betrag</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {items.map((item) => (
                            <TableRow key={item.id}>
                                <TableCell>
                                    <Checkbox
                                        label={item.name}
                                        hint={item.article_number ?? undefined}
                                        checked={picked.includes(item.id)}
                                        onChange={(e) =>
                                            setPicked(
                                                e.target.checked
                                                    ? [...picked, item.id]
                                                    : picked.filter(
                                                          (id) =>
                                                              id !== item.id,
                                                      ),
                                            )
                                        }
                                    />
                                </TableCell>
                                <TableCell>{item.order_number}</TableCell>
                                <TableCell>{item.delivery}</TableCell>
                                <TableCell numeric>{item.quantity}</TableCell>
                                <TableCell>
                                    <Input
                                        className="w-28"
                                        inputMode="decimal"
                                        aria-label={`Preis je Stück, ${item.name}, ${item.order_number}`}
                                        aria-invalid={
                                            errors[`prices.${item.id}`]
                                                ? true
                                                : undefined
                                        }
                                        value={prices[item.id]}
                                        onChange={(e) =>
                                            setPrices({
                                                ...prices,
                                                [item.id]: e.target.value,
                                            })
                                        }
                                    />
                                    {errors[`prices.${item.id}`] ? (
                                        <span className="block text-sm text-destructive">
                                            {errors[`prices.${item.id}`]}
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell numeric>
                                    {chf(
                                        item.quantity * cents(prices[item.id]),
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
                <PriceRises
                    {...props}
                    chosen={chosen}
                    prices={prices}
                    onAsk={(order) =>
                        router.post('/einkauf/bestellungen/freigabe', {
                            order_id: order.id,
                            prices: pricesOf(
                                items.filter(
                                    ({ order_id }) => order_id === order.id,
                                ),
                            ),
                        })
                    }
                />
                <p className="text-lg font-semibold tabular-nums">
                    Total {chf(total)} inkl. MWST
                </p>
                <div className="grid max-w-2xl gap-4 sm:grid-cols-2">
                    <Field
                        label="Bestellt am"
                        error={errors.ordered_on}
                        required
                    >
                        <Input
                            type="date"
                            max={today}
                            value={form.data.ordered_on}
                            onChange={(e) =>
                                form.setData('ordered_on', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Nummer des Lieferanten"
                        hint="Freiwillig, zum Beispiel aus dem Webshop."
                        error={errors.supplier_reference}
                    >
                        <Input
                            maxLength={100}
                            value={form.data.supplier_reference}
                            onChange={(e) =>
                                form.setData(
                                    'supplier_reference',
                                    e.target.value,
                                )
                            }
                        />
                    </Field>
                </div>
                <Button
                    type="submit"
                    className="self-start"
                    loading={form.processing}
                    disabled={chosen.length === 0}
                >
                    Bestellung erfassen
                </Button>
            </form>
        </AppLayout>
    );
}

/** Bestellungen, die mit den neuen Preisen eine neue Freigabe brauchen (SH12). */
function PriceRises({
    orders,
    limits,
    chosen,
    prices,
    onAsk,
}: Props & {
    chosen: Item[];
    prices: Record<string, string>;
    onAsk: (order: Order) => void;
}) {
    return orders.map((order) => {
        const rise = chosen
            .filter(({ order_id }) => order_id === order.id)
            .reduce(
                (sum, item) =>
                    sum +
                    item.quantity *
                        (cents(prices[item.id]) - item.unit_price_cents),
                order.extra_cents,
            );
        if (
            rise <= limits.cents ||
            rise * 100 <= order.approved_cents * limits.percent
        ) {
            return null;
        }

        return (
            <Alert
                key={order.id}
                variant="warning"
                title={`Bestellung ${order.number} braucht eine neue Freigabe`}
            >
                <p>
                    Sie wird {chf(rise)} teurer als freigegeben.{' '}
                    {order.is_untouched
                        ? 'Bis zur neuen Freigabe können Sie sie nicht bestellen.'
                        : 'Ein Teil ist schon bestellt. Stornieren Sie die Position; sie lässt sich neu bestellen.'}
                </p>
                {order.is_untouched ? (
                    <Button
                        variant="outline"
                        className="mt-2"
                        onClick={() => onAsk(order)}
                    >
                        {`${order.number} mit neuen Preisen zur Freigabe geben`}
                    </Button>
                ) : null}
            </Alert>
        );
    });
}

function TenderHint({ cents }: { cents: number }) {
    return (
        <Alert variant="warning" title="Vergaberecht prüfen">
            Die Bestellungen dieses Jahres bei diesem Lieferanten erreichen{' '}
            {chf(cents)}. Klären Sie, ob eine Ausschreibung oder mehrere
            Offerten nötig sind.
        </Alert>
    );
}
