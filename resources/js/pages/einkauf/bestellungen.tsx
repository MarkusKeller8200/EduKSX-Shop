import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    EmptyState,
    Field,
    NativeSelect,
    Pagination,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { PackageCheck } from '@eduksx/ui/lucide';
import { type FormEvent, useState } from 'react';
import CancelDialog from '@/components/cancel-dialog';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';
import { chf, day } from '@/lib/format';
import { type OrderStatus, STATUS_VARIANT } from '@/lib/order-status';

type Open = {
    id: string;
    name: string;
    order_number: string;
    delivery: string | null;
    supplier: string | null;
    quantity: number;
    unit_price_cents: number;
};

type Purchase = {
    id: string;
    number: string;
    supplier: string;
    supplier_reference: string | null;
    ordered_on: string;
    total_cents: number;
    state: { value: OrderStatus; label: string };
};

type Props = {
    open: Open[];
    suppliers: Option[];
    purchases: Purchase[];
    page: number;
    pageCount: number;
};

export default function PurchasingPage(props: Props) {
    const { open, purchases, page, pageCount } = props;

    return (
        <AppLayout
            title="Bestellen"
            lead="Freigegebene Positionen gesammelt beim Lieferanten bestellen."
        >
            {open.length === 0 && purchases.length === 0 ? (
                <EmptyState
                    icon={<PackageCheck />}
                    title="Nichts zu bestellen"
                    description="Hier erscheinen Bestellungen, sobald sie freigegeben sind."
                />
            ) : null}
            {open.length > 0 ? <OpenItems {...props} /> : null}
            {purchases.length > 0 ? (
                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">
                        Bestellt beim Lieferanten
                    </h2>
                    <Purchases purchases={purchases} />
                    {pageCount > 1 ? (
                        <Pagination
                            page={page}
                            pageCount={pageCount}
                            onPageChange={(seite) =>
                                router.get('/einkauf/bestellungen', { seite })
                            }
                        />
                    ) : null}
                </section>
            ) : null}
        </AppLayout>
    );
}

function OpenItems({ open, suppliers }: Props) {
    const [supplier, setSupplier] = useState(
        suppliers.length === 1 ? suppliers[0].value : '',
    );
    const [cancelling, setCancelling] = useState<Open | null>(null);
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        router.get('/einkauf/bestellungen/neu', { lieferant: supplier });
    };

    return (
        <section className="flex flex-col gap-3">
            <h2 className="text-lg font-semibold">Zu bestellen</h2>
            <form
                onSubmit={submit}
                className="flex max-w-2xl flex-wrap items-end gap-3"
            >
                <Field label="Lieferant" className="min-w-60 flex-1">
                    <NativeSelect
                        placeholder="Bitte wählen"
                        value={supplier}
                        onChange={(e) => setSupplier(e.target.value)}
                    >
                        <Options items={suppliers} />
                    </NativeSelect>
                </Field>
                <Button type="submit" disabled={supplier === ''}>
                    Positionen wählen
                </Button>
            </form>
            <Table scrollLabel="Zu bestellen">
                <TableHeader>
                    <TableRow>
                        <TableHead>Bestellung</TableHead>
                        <TableHead>Artikel</TableHead>
                        <TableHead>Lieferant</TableHead>
                        <TableHead>Lieferort</TableHead>
                        <TableHead numeric>Menge</TableHead>
                        <TableHead numeric>Betrag</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {open.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell>{item.order_number}</TableCell>
                            <TableCell>{item.name}</TableCell>
                            <TableCell>
                                {item.supplier ?? 'Freier Wunsch'}
                            </TableCell>
                            <TableCell>{item.delivery}</TableCell>
                            <TableCell numeric>{item.quantity}</TableCell>
                            <TableCell numeric>
                                {chf(item.quantity * item.unit_price_cents)}
                            </TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`${item.name} aus ${item.order_number} stornieren`}
                                    onClick={() => setCancelling(item)}
                                >
                                    Stornieren
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {cancelling ? (
                <CancelDialog
                    itemId={cancelling.id}
                    name={cancelling.name}
                    quantity={cancelling.quantity}
                    onClose={() => setCancelling(null)}
                />
            ) : null}
        </section>
    );
}

function Purchases({ purchases }: { purchases: Purchase[] }) {
    return (
        <Table scrollLabel="Bestellt beim Lieferanten">
            <TableHeader>
                <TableRow>
                    <TableHead>Nummer</TableHead>
                    <TableHead>Lieferant</TableHead>
                    <TableHead>Bestellt am</TableHead>
                    <TableHead numeric>Betrag</TableHead>
                    <TableHead>Stand</TableHead>
                    <TableHead>Aktion</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {purchases.map((purchase) => (
                    <TableRow key={purchase.id}>
                        <TableCell>
                            {purchase.number}
                            {purchase.supplier_reference ? (
                                <span className="block text-sm text-muted-foreground">
                                    {purchase.supplier_reference}
                                </span>
                            ) : null}
                        </TableCell>
                        <TableCell>{purchase.supplier}</TableCell>
                        <TableCell>{day(purchase.ordered_on)}</TableCell>
                        <TableCell numeric>
                            {chf(purchase.total_cents)}
                        </TableCell>
                        <TableCell>
                            <Badge
                                variant={STATUS_VARIANT[purchase.state.value]}
                            >
                                {purchase.state.label}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <Button
                                variant="outline"
                                size="sm"
                                aria-label={`${purchase.number} öffnen`}
                                onClick={() =>
                                    router.get(
                                        `/einkauf/bestellungen/${purchase.id}`,
                                    )
                                }
                            >
                                Öffnen
                            </Button>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
