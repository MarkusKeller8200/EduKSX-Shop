import { router } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    buttonClasses,
    Field,
    Input,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import CancelDialog from '@/components/cancel-dialog';
import Cancelled from '@/components/cancelled';
import DeliveryDialog from '@/components/delivery-dialog';
import FormDialog from '@/components/form-dialog';
import SupplierFacts, { type SupplierInfo } from '@/components/supplier-facts';
import AppLayout from '@/layouts/app-layout';
import { chf, day } from '@/lib/format';
import { type OrderStatus, STATUS_VARIANT } from '@/lib/order-status';

type Item = {
    id: string;
    item_id: string;
    name: string;
    article_number: string | null;
    order_number: string;
    delivery: string | null;
    requester: string | null;
    quantity: number;
    received_quantity: number;
    cancelled_quantity: number;
    open_quantity: number;
    unit_price_cents: number;
};

type Receipt = {
    id: string;
    name: string;
    quantity: number;
    received_on: string;
    received_by: string | null;
    can_undo: boolean;
};

type BudgetPart = {
    id: string;
    name: string;
    expected_cents: number;
    invoice: {
        invoice_number: string;
        invoiced_on: string;
        amount_cents: number;
        lock_version: number;
    } | null;
    /** Warum der Betrag jetzt nicht erfasst werden kann */
    block: string | null;
};

type Props = {
    purchase: {
        id: string;
        number: string;
        supplier: SupplierInfo;
        supplier_reference: string | null;
        ordered_on: string;
        ordered_by: string | null;
        total_cents: number;
        state: { value: OrderStatus; label: string };
        lock_version: number;
    };
    items: Item[];
    receipts: Receipt[];
    budgets: BudgetPart[];
    isTenderHint: boolean;
    yearCents: number;
    today: string;
};

const URL = '/einkauf/bestellungen';

export default function PurchasePage(props: Props) {
    const { purchase, items, receipts, budgets } = props;
    const [dialog, setDialog] = useState<'delivery' | 'reference' | null>(null);
    const open = items.filter(({ open_quantity }) => open_quantity > 0);
    const close = (): void => setDialog(null);

    return (
        <AppLayout title={`${purchase.number}, ${purchase.supplier.name}`}>
            <p className="flex flex-wrap items-center gap-2">
                <Badge variant={STATUS_VARIANT[purchase.state.value]}>
                    {purchase.state.label}
                </Badge>
                {[
                    `bestellt am ${day(purchase.ordered_on)}`,
                    purchase.ordered_by && `von ${purchase.ordered_by}`,
                    purchase.supplier_reference &&
                        `Nummer des Lieferanten: ${purchase.supplier_reference}`,
                ]
                    .filter(Boolean)
                    .join(', ')}
            </p>
            {props.isTenderHint ? (
                <Alert variant="warning" title="Vergaberecht prüfen">
                    Die Bestellungen dieses Jahres bei diesem Lieferanten
                    erreichen {chf(props.yearCents)}. Klären Sie, ob eine
                    Ausschreibung oder mehrere Offerten nötig sind.
                </Alert>
            ) : null}
            <SupplierFacts supplier={purchase.supplier} />
            <div className="flex flex-wrap gap-2">
                {open.length > 0 ? (
                    <Button onClick={() => setDialog('delivery')}>
                        Lieferung erfassen
                    </Button>
                ) : null}
                <a
                    href={`${URL}/${purchase.id}/pdf`}
                    download
                    className={buttonClasses({ variant: 'outline' })}
                >
                    PDF für den Lieferanten
                </a>
                <Button
                    variant="outline"
                    onClick={() => setDialog('reference')}
                >
                    Nummer des Lieferanten
                </Button>
            </div>
            <Items items={items} />
            <p className="text-lg font-semibold tabular-nums">
                Total {chf(purchase.total_cents)} inkl. MWST
            </p>
            {receipts.length > 0 ? <Receipts receipts={receipts} /> : null}
            {budgets.length > 0 ? (
                <Invoices
                    purchaseId={purchase.id}
                    budgets={budgets}
                    today={props.today}
                />
            ) : null}
            {dialog === 'delivery' ? (
                <DeliveryDialog
                    url={`${URL}/${purchase.id}/lieferung`}
                    lines={open.map((item) => ({
                        id: item.id,
                        name: `${item.name} (${item.order_number})`,
                        open: item.open_quantity,
                    }))}
                    today={props.today}
                    onClose={close}
                />
            ) : null}
            {dialog === 'reference' ? (
                <FormDialog
                    title="Nummer des Lieferanten"
                    description="Zum Beispiel von der Auftragsbestätigung. Sie steht auch auf dem PDF."
                    url={URL}
                    id={purchase.id}
                    onClose={close}
                    initial={{
                        supplier_reference: purchase.supplier_reference ?? '',
                        lock_version: purchase.lock_version,
                    }}
                >
                    {({ data, errors, set }) => (
                        <Field label="Nummer" error={errors.supplier_reference}>
                            <Input
                                maxLength={100}
                                value={data.supplier_reference}
                                onChange={(e) =>
                                    set('supplier_reference', e.target.value)
                                }
                            />
                        </Field>
                    )}
                </FormDialog>
            ) : null}
        </AppLayout>
    );
}

function Items({ items }: { items: Item[] }) {
    const [cancelling, setCancelling] = useState<Item | null>(null);

    return (
        <>
            <Table scrollLabel="Positionen">
                <TableHeader>
                    <TableRow>
                        <TableHead>Artikel</TableHead>
                        <TableHead>Bestellung</TableHead>
                        <TableHead>Übergabe</TableHead>
                        <TableHead numeric>Menge</TableHead>
                        <TableHead numeric>Geliefert</TableHead>
                        <TableHead numeric>Preis je Stück</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {items.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell>
                                <span className="block">{item.name}</span>
                                {item.article_number ? (
                                    <span className="text-sm text-muted-foreground">
                                        {item.article_number}
                                    </span>
                                ) : null}
                            </TableCell>
                            <TableCell>{item.order_number}</TableCell>
                            <TableCell>
                                {[item.delivery, item.requester]
                                    .filter(Boolean)
                                    .join(', ')}
                            </TableCell>
                            <TableCell numeric>
                                {item.quantity}
                                <Cancelled quantity={item.cancelled_quantity} />
                            </TableCell>
                            <TableCell numeric>
                                {item.received_quantity}
                            </TableCell>
                            <TableCell numeric>
                                {chf(item.unit_price_cents)}
                            </TableCell>
                            <TableCell>
                                {item.open_quantity > 0 ? (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Rest von ${item.name} aus ${item.order_number} stornieren`}
                                        onClick={() => setCancelling(item)}
                                    >
                                        Stornieren
                                    </Button>
                                ) : null}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {cancelling ? (
                <CancelDialog
                    itemId={cancelling.item_id}
                    name={cancelling.name}
                    quantity={cancelling.open_quantity}
                    onClose={() => setCancelling(null)}
                />
            ) : null}
        </>
    );
}

function Receipts({ receipts }: { receipts: Receipt[] }) {
    return (
        <section className="flex max-w-2xl flex-col gap-3">
            <h2 className="text-lg font-semibold">Lieferungen</h2>
            <ul className="divide-y divide-border rounded-lg border border-border">
                {receipts.map((receipt) => (
                    <li
                        key={receipt.id}
                        className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5"
                    >
                        <span>
                            {day(receipt.received_on)}: {receipt.quantity} ×{' '}
                            {receipt.name}
                            {receipt.received_by
                                ? `, bestätigt von ${receipt.received_by}`
                                : ''}
                        </span>
                        {receipt.can_undo ? (
                            <Button
                                variant="outline"
                                size="sm"
                                aria-label={`Lieferung ${receipt.name} vom ${day(receipt.received_on)} zurücknehmen`}
                                onClick={() =>
                                    router.delete(
                                        `${URL}/lieferungen/${receipt.id}`,
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Zurücknehmen
                            </Button>
                        ) : null}
                    </li>
                ))}
            </ul>
        </section>
    );
}

function Invoices({
    purchaseId,
    budgets,
    today,
}: {
    purchaseId: string;
    budgets: BudgetPart[];
    today: string;
}) {
    const [editing, setEditing] = useState<BudgetPart | null>(null);

    return (
        <section className="flex max-w-2xl flex-col gap-3">
            <h2 className="text-lg font-semibold">Rechnungsbetrag</h2>
            <p>
                Je Budget ein Betrag, inkl. MWST und Versand. Die Rechnung
                selbst bleibt im Finanzsystem.
            </p>
            <ul className="divide-y divide-border rounded-lg border border-border">
                {budgets.map((budget) => (
                    <li
                        key={budget.id}
                        className="flex flex-col items-start gap-2 px-4 py-3"
                    >
                        <span className="font-medium">{budget.name}</span>
                        <span>
                            {budget.invoice
                                ? `${chf(budget.invoice.amount_cents)}, Rechnung ${budget.invoice.invoice_number} vom ${day(budget.invoice.invoiced_on)}`
                                : `Erwartet ${chf(budget.expected_cents)}`}
                        </span>
                        {budget.block ? (
                            <span className="text-sm text-muted-foreground">
                                {budget.block}
                            </span>
                        ) : (
                            <Button
                                variant="outline"
                                size="sm"
                                aria-label={`Rechnungsbetrag ${budget.name} ${budget.invoice ? 'berichtigen' : 'erfassen'}`}
                                onClick={() => setEditing(budget)}
                            >
                                {budget.invoice ? 'Berichtigen' : 'Erfassen'}
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
            {editing ? (
                <InvoiceDialog
                    url={`${URL}/${purchaseId}/rechnungen`}
                    budget={editing}
                    today={today}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </section>
    );
}

function InvoiceDialog({
    url,
    budget,
    today,
    onClose,
}: {
    url: string;
    budget: BudgetPart;
    today: string;
    onClose: () => void;
}) {
    const { invoice } = budget;

    return (
        <FormDialog
            title="Rechnungsbetrag erfassen"
            description={`${budget.name}: Der Betrag gilt danach als verbraucht.`}
            url={url}
            id={budget.id}
            onClose={onClose}
            initial={{
                invoice_number: invoice?.invoice_number ?? '',
                invoiced_on: invoice?.invoiced_on ?? today,
                amount: (
                    (invoice?.amount_cents ?? budget.expected_cents) / 100
                ).toFixed(2),
                lock_version: invoice?.lock_version ?? 0,
            }}
        >
            {({ data, errors, set }) => (
                <>
                    <Field
                        label="Rechnungsnummer"
                        error={errors.invoice_number}
                        required
                    >
                        <Input
                            maxLength={60}
                            value={data.invoice_number}
                            onChange={(e) =>
                                set('invoice_number', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Rechnungsdatum"
                        error={errors.invoiced_on}
                        required
                    >
                        <Input
                            type="date"
                            max={today}
                            value={data.invoiced_on}
                            onChange={(e) => set('invoiced_on', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Betrag in CHF, inkl. MWST"
                        hint="Nur der Teil für dieses Budget."
                        error={errors.amount}
                        required
                    >
                        <Input
                            inputMode="decimal"
                            value={data.amount}
                            onChange={(e) => set('amount', e.target.value)}
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}
