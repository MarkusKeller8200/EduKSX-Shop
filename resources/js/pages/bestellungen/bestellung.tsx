import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Badge,
    Button,
    EmptyState,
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
import { Plus, ShoppingBasket } from '@eduksx/ui/lucide';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { AmountFields, amountValues } from '@/components/amount-fields';
import Cancelled from '@/components/cancelled';
import DeliveryDialog from '@/components/delivery-dialog';
import FormDialog from '@/components/form-dialog';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';
import { chf, day, percent } from '@/lib/format';
import {
    type Decision,
    DECISION_VARIANT,
    type OrderStatus,
    STATUS_VARIANT,
} from '@/lib/order-status';

type Order = {
    id: string;
    number: string | null;
    status: OrderStatus;
    status_label: string;
    submitted_on: string | null;
    budget_id: string | null;
    delivery_unit_id: string | null;
    class_unit_id: string | null;
    pupil_count: number | null;
    reason: string | null;
    budget: string | null;
    delivery: string | null;
    class: string | null;
    total_cents: number;
    cancel_reason: string | null;
    can_withdraw: boolean;
    lock_version: number;
};

type Item = {
    id: string;
    name: string;
    quantity: number;
    per_pupil: number | null;
    spare_quantity: number | null;
    unit_price_cents: number;
    vat_rate_basis_points: number | null;
    is_free_request: boolean;
    is_open: boolean;
    is_gone: boolean;
    cancelled_quantity: number;
    /** Kennung der bestellten Position; null: noch nicht bestellt */
    purchase_id: string | null;
    received_quantity: number;
    lock_version: number;
};

type Question = {
    id: string;
    from: string;
    decision: Decision;
    decision_label: string;
    reason: string | null;
    decided_on: string;
};

type Props = {
    /** null: leerer Warenkorb */
    order: Order | null;
    items: Item[];
    questions: Question[];
    isEditable: boolean;
    today: string;
    budgets: (Option & { approvers: string[]; is_short: boolean })[];
    houses: Option[];
    classes: Option[];
};

const ITEMS_URL = '/bestellungen/positionen';

/** Warenkorb und einzelne Bestellung: bis zum Einreichen zum Ändern, danach zum Lesen. */
export default function OrderPage(props: Props) {
    const { order, items, questions, isEditable } = props;
    const isCart = !order?.number;
    const [isWishing, setIsWishing] = useState(false);
    const wish = (
        <Button
            className="self-start"
            variant="outline"
            icon={<Plus />}
            onClick={() => setIsWishing(true)}
        >
            Freier Wunsch
        </Button>
    );

    return (
        <AppLayout
            title={isCart ? 'Warenkorb' : `Bestellung ${order?.number}`}
            lead={
                isCart
                    ? 'Prüfen Sie die Artikel und reichen Sie die Bestellung ein.'
                    : undefined
            }
        >
            {order && !isCart ? (
                <p className="flex flex-wrap items-center gap-2">
                    <Badge variant={STATUS_VARIANT[order.status]}>
                        {order.status_label}
                    </Badge>
                    {order.submitted_on
                        ? `eingereicht am ${day(order.submitted_on)}`
                        : null}
                </p>
            ) : null}
            {questions.map((question, index) => (
                <Alert
                    key={question.id}
                    variant={
                        order?.status === 'returned' &&
                        index === questions.length - 1
                            ? 'warning'
                            : DECISION_VARIANT[question.decision]
                    }
                    title={`${question.decision_label}, ${question.from}, ${day(question.decided_on)}`}
                >
                    {question.reason}
                </Alert>
            ))}
            {order === null || items.length === 0 ? (
                <>
                    <EmptyState
                        icon={<ShoppingBasket />}
                        title="Hier liegt noch nichts"
                        description="Artikel fügen Sie im Katalog hinzu. Fehlt etwas, erfassen Sie einen freien Wunsch."
                        action={
                            <Button onClick={() => router.get('/katalog')}>
                                Zum Katalog
                            </Button>
                        }
                    />
                    {wish}
                </>
            ) : (
                <>
                    <Items
                        items={items}
                        order={order}
                        isEditable={isEditable}
                    />
                    {isEditable ? wish : null}
                    {isEditable ? (
                        <Editor key={order.id} {...props} order={order} />
                    ) : (
                        <Details order={order} />
                    )}
                </>
            )}
            {order ? (
                <Actions
                    order={order}
                    isCart={isCart}
                    items={items}
                    today={props.today}
                />
            ) : null}
            {isWishing ? (
                <WishDialog
                    orderId={isCart ? '' : (order?.id ?? '')}
                    pupilCount={order?.pupil_count ?? null}
                    onClose={() => setIsWishing(false)}
                />
            ) : null}
        </AppLayout>
    );
}

function Items({
    items,
    order,
    isEditable,
}: {
    items: Item[];
    order: Order;
    isEditable: boolean;
}) {
    const [editing, setEditing] = useState<Item | null>(null);
    const hasDelivery = items.some((item) => item.purchase_id !== null);

    return (
        <>
            <Table scrollLabel="Positionen">
                <TableHeader>
                    <TableRow>
                        <TableHead>Artikel</TableHead>
                        <TableHead className="text-right">Menge</TableHead>
                        <TableHead className="text-right">
                            Preis je Stück
                        </TableHead>
                        <TableHead className="text-right">Betrag</TableHead>
                        {isEditable ? <TableHead>Aktion</TableHead> : null}
                        {hasDelivery ? <TableHead>Lieferung</TableHead> : null}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {items.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell>
                                <span className="block">{item.name}</span>
                                <span className="flex flex-wrap gap-2">
                                    {item.is_free_request ? (
                                        <Badge variant="outline">
                                            Freier Wunsch
                                        </Badge>
                                    ) : null}
                                    {item.is_gone ? (
                                        <Badge variant="destructive">
                                            Nicht mehr im Katalog
                                        </Badge>
                                    ) : null}
                                </span>
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {item.quantity}
                                <Cancelled quantity={item.cancelled_quantity} />
                                {item.per_pupil === null ? null : (
                                    <span className="block text-sm text-muted-foreground">
                                        {item.per_pupil} je Kind
                                        {item.spare_quantity
                                            ? `, ${item.spare_quantity} Reserve`
                                            : ''}
                                    </span>
                                )}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {chf(item.unit_price_cents)}
                                <span className="block text-sm text-muted-foreground">
                                    {item.is_open
                                        ? 'geschätzt'
                                        : item.vat_rate_basis_points === null
                                          ? 'inkl. MWST'
                                          : `inkl. ${percent(item.vat_rate_basis_points)} MWST`}
                                </span>
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {chf(
                                    (item.quantity - item.cancelled_quantity) *
                                        item.unit_price_cents,
                                )}
                            </TableCell>
                            {hasDelivery ? (
                                <TableCell>{deliveryState(item)}</TableCell>
                            ) : null}
                            {isEditable ? (
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            aria-label={`${item.name} ändern`}
                                            onClick={() => setEditing(item)}
                                        >
                                            Ändern
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            aria-label={`${item.name} entfernen`}
                                            onClick={() =>
                                                router.delete(
                                                    `${ITEMS_URL}/${item.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Entfernen
                                        </Button>
                                    </span>
                                </TableCell>
                            ) : null}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <p className="text-lg font-semibold tabular-nums">
                Total {chf(order.total_cents)} inkl. MWST
            </p>
            {editing ? (
                editing.is_free_request ? (
                    <WishDialog
                        item={editing}
                        orderId={order.id}
                        pupilCount={order.pupil_count}
                        onClose={() => setEditing(null)}
                    />
                ) : (
                    <FormDialog
                        title={editing.name}
                        url={ITEMS_URL}
                        id={editing.id}
                        onClose={() => setEditing(null)}
                        initial={{
                            ...amountValues(editing),
                            lock_version: editing.lock_version,
                        }}
                    >
                        {(form) => (
                            <AmountFields
                                form={form}
                                pupilCount={order.pupil_count}
                            />
                        )}
                    </FormDialog>
                )
            ) : null}
        </>
    );
}

function WishDialog({
    item,
    orderId,
    pupilCount,
    onClose,
}: {
    item?: Item;
    orderId: string;
    pupilCount: number | null;
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={item ? 'Freien Wunsch ändern' : 'Freier Wunsch'}
            description="Der Einkauf ergänzt Artikel und Preis, bevor jemand freigibt."
            url={ITEMS_URL}
            id={item?.id}
            onClose={onClose}
            initial={{
                order_id: orderId,
                name: item?.name ?? '',
                price: item ? (item.unit_price_cents / 100).toFixed(2) : '',
                ...amountValues(item),
                lock_version: item?.lock_version ?? 0,
            }}
        >
            {(form) => (
                <>
                    <Field
                        label="Was brauchen Sie?"
                        hint="Zum Beispiel Marke, Modell und Farbe. Keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf."
                        error={form.errors.name}
                        required
                    >
                        <Textarea
                            maxLength={200}
                            value={form.data.name}
                            onChange={(e) => form.set('name', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Geschätzter Preis je Stück in CHF"
                        error={form.errors.price}
                        required
                    >
                        <Input
                            inputMode="decimal"
                            value={form.data.price}
                            onChange={(e) => form.set('price', e.target.value)}
                        />
                    </Field>
                    <AmountFields form={form} pupilCount={pupilCount} />
                </>
            )}
        </FormDialog>
    );
}

function Editor({ order, budgets, houses, classes }: Props & { order: Order }) {
    const [hasClassChange, setHasClassChange] = useState(false);

    return (
        <>
            {classes.length > 0 ? (
                // neuer Schlüssel nach dem Speichern: Das Formular übernimmt den neuen Stand
                <ClassForm
                    key={order.lock_version}
                    order={order}
                    classes={classes}
                    onChange={setHasClassChange}
                />
            ) : null}
            <DetailsForm
                order={order}
                budgets={budgets}
                houses={houses}
                hasClassChange={hasClassChange}
            />
        </>
    );
}

function ClassForm({
    order,
    classes,
    onChange,
}: {
    order: Order;
    classes: Option[];
    onChange: (hasChange: boolean) => void;
}) {
    const form = useForm({
        class_unit_id: order.class_unit_id ?? '',
        pupil_count: String(order.pupil_count ?? ''),
        lock_version: order.lock_version,
    });
    const errors: Partial<Record<string, string>> = form.errors;
    const change = (key: 'class_unit_id' | 'pupil_count', value: string) => {
        form.setData(key, value);
        onChange(true);
    };
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put(`/bestellungen/${order.id}/klasse`, {
            preserveScroll: true,
            onSuccess: () => onChange(false),
        });
    };

    return (
        <section className="flex max-w-2xl flex-col gap-4">
            <h2 className="text-lg font-semibold">Für eine Klasse</h2>
            <p>
                Mit einer Klasse rechnet der Shop die Mengen je Kind. Wählen Sie
                danach bei der Position «Ändern» und «Je Kind rechnen». Erfasst
                wird nur die Anzahl, keine Namen.
            </p>
            <form
                onSubmit={submit}
                noValidate
                className="grid items-end gap-4 sm:grid-cols-3"
            >
                <Field label="Klasse" error={errors.class_unit_id}>
                    <NativeSelect
                        value={form.data.class_unit_id}
                        onChange={(e) =>
                            change('class_unit_id', e.target.value)
                        }
                    >
                        <option value="">Keine Klasse</option>
                        <Options items={classes} />
                    </NativeSelect>
                </Field>
                <Field label="Anzahl Kinder" error={errors.pupil_count}>
                    <Input
                        type="number"
                        min={1}
                        max={500}
                        value={form.data.pupil_count}
                        onChange={(e) => change('pupil_count', e.target.value)}
                    />
                </Field>
                <Button
                    type="submit"
                    variant="outline"
                    className="justify-self-start"
                    loading={form.processing}
                >
                    Mengen rechnen
                </Button>
            </form>
        </section>
    );
}

function DetailsForm({
    order,
    budgets,
    houses,
    hasClassChange,
}: {
    order: Order;
    budgets: Props['budgets'];
    houses: Option[];
    hasClassChange: boolean;
}) {
    const form = useForm({
        budget_id: order.budget_id ?? '',
        delivery_unit_id:
            order.delivery_unit_id ??
            (houses.length === 1 ? houses[0].value : ''),
        reason: order.reason ?? '',
    });
    const { data, setData } = form;
    const errors: Partial<Record<string, string>> = form.errors;
    const budget = budgets.find(({ value }) => value === data.budget_id);
    const send = (submit: boolean): void => {
        // gesendet wird der Betrag, der auf der Seite steht: Hat er sich geändert, fragt der Server zurück
        form.transform((values) => ({
            ...values,
            submit,
            total_cents: order.total_cents,
            lock_version: order.lock_version,
        }));
        form.put(`/bestellungen/${order.id}`, { preserveScroll: true });
    };

    return (
        <section className="flex max-w-2xl flex-col gap-4">
            <h2 className="text-lg font-semibold">Angaben zur Bestellung</h2>
            {(errors.items ?? errors.lock_version) ? (
                <Alert variant="destructive" announce>
                    {errors.items ?? errors.lock_version}
                </Alert>
            ) : null}
            <form
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    send(true);
                }}
            >
                <Field label="Budget" error={errors.budget_id} required>
                    <NativeSelect
                        placeholder="Bitte wählen"
                        value={data.budget_id}
                        onChange={(e) => setData('budget_id', e.target.value)}
                    >
                        <Options items={budgets} />
                    </NativeSelect>
                </Field>
                {budgets.length === 0 ? (
                    <Alert variant="info">
                        Heute gilt noch kein Budget. Die Finanzen legen es an.
                    </Alert>
                ) : null}
                {budget ? (
                    <p role="status">
                        {budget.approvers.length > 0
                            ? `Es gibt frei: ${budget.approvers.join(' oder ')}.`
                            : 'Für dieses Budget ist ausser Ihnen noch niemand zuständig. Sie können einreichen, die Finanzen ordnen jemanden zu.'}
                    </p>
                ) : null}
                {budget?.is_short ? (
                    <Alert variant="warning" announce>
                        Der Betrag ist höher als der verfügbare Rest in diesem
                        Budget. Sie können einreichen, freigeben müssen dann
                        zwei Personen.
                    </Alert>
                ) : null}
                <Field
                    label="Lieferort"
                    error={errors.delivery_unit_id}
                    required
                >
                    <NativeSelect
                        placeholder="Bitte wählen"
                        value={data.delivery_unit_id}
                        onChange={(e) =>
                            setData('delivery_unit_id', e.target.value)
                        }
                    >
                        <Options items={houses} />
                    </NativeSelect>
                </Field>
                <Field
                    label="Begründung"
                    hint="Wofür brauchen Sie das? Keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf."
                    error={errors.reason}
                    required
                >
                    <Textarea
                        maxLength={500}
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                    />
                </Field>
                {hasClassChange ? (
                    <Alert variant="info">
                        Klicken Sie zuerst bei der Klasse auf «Mengen rechnen».
                    </Alert>
                ) : null}
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="submit"
                        loading={form.processing}
                        disabled={hasClassChange}
                    >
                        Einreichen
                    </Button>
                    <Button
                        variant="outline"
                        disabled={form.processing || hasClassChange}
                        onClick={() => send(false)}
                    >
                        Nur speichern
                    </Button>
                </div>
            </form>
        </section>
    );
}

function Details({ order }: { order: Order }) {
    const rows = [
        ['Budget', order.budget],
        ['Lieferort', order.delivery],
        [
            'Klasse',
            order.class ? `${order.class}, ${order.pupil_count} Kinder` : null,
        ],
        ['Begründung', order.reason],
        ['Grund des Stornos', order.cancel_reason],
    ].filter(([, value]) => value);

    return (
        <dl className="grid max-w-2xl gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
            {rows.map(([label, value]) => (
                <div key={label} className="contents">
                    <dt className="font-semibold">{label}</dt>
                    <dd className="whitespace-pre-line">{value}</dd>
                </div>
            ))}
        </dl>
    );
}

/** Offene Stück einer bestellten Position. */
const openQuantity = (item: Item): number =>
    item.quantity - item.cancelled_quantity - item.received_quantity;

function deliveryState(item: Item): string {
    if (item.quantity === item.cancelled_quantity) {
        return 'Storniert';
    }
    if (item.purchase_id === null) {
        return 'Noch nicht bestellt';
    }
    if (openQuantity(item) === 0) {
        return 'Geliefert';
    }

    return item.received_quantity > 0
        ? `${item.received_quantity} geliefert, ${openQuantity(item)} offen`
        : 'Bestellt';
}

function Actions({
    order,
    isCart,
    items,
    today,
}: {
    order: Order;
    isCart: boolean;
    items: Item[];
    today: string;
}) {
    const [isAsking, setIsAsking] = useState(false);
    const [isReceiving, setIsReceiving] = useState(false);
    const open = items.flatMap((item) =>
        item.purchase_id !== null && openQuantity(item) > 0
            ? [
                  {
                      id: item.purchase_id,
                      name: item.name,
                      open: openQuantity(item),
                  },
              ]
            : [],
    );
    const url = `/bestellungen/${order.id}`;

    return (
        <div className="flex flex-wrap gap-2">
            {open.length > 0 ? (
                <Button onClick={() => setIsReceiving(true)}>
                    Lieferung bestätigen
                </Button>
            ) : null}
            {isReceiving ? (
                <DeliveryDialog
                    url={`${url}/lieferung`}
                    lines={open}
                    today={today}
                    onClose={() => setIsReceiving(false)}
                />
            ) : null}
            {isCart ? null : (
                <Button
                    variant="outline"
                    onClick={() => router.post(`${url}/nochmals`)}
                >
                    Nochmals bestellen
                </Button>
            )}
            {isCart || order.can_withdraw ? (
                <Button variant="outline" onClick={() => setIsAsking(true)}>
                    {isCart ? 'Warenkorb leeren' : 'Zurückziehen'}
                </Button>
            ) : null}
            <AlertDialog
                open={isAsking}
                onOpenChange={setIsAsking}
                title={
                    isCart
                        ? 'Warenkorb leeren?'
                        : `Bestellung ${order.number} zurückziehen?`
                }
                description={
                    isCart
                        ? 'Alle Artikel und Angaben werden gelöscht.'
                        : 'Niemand gibt sie mehr frei. Mit «Nochmals bestellen» legen Sie die Artikel wieder in den Warenkorb.'
                }
                confirmLabel={isCart ? 'Leeren' : 'Zurückziehen'}
                onConfirm={() =>
                    isCart
                        ? router.delete('/warenkorb')
                        : router.post(`${url}/zurueckziehen`)
                }
            />
        </div>
    );
}
