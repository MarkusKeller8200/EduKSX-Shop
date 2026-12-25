import {
    Alert,
    Badge,
    Button,
    Field,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Textarea,
} from '@eduksx/ui';
import { useState } from 'react';
import Cancelled from '@/components/cancelled';
import FormDialog from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { chf, day, percent } from '@/lib/format';
import {
    type BudgetState,
    type Decision,
    DECISION_VARIANT,
    type OrderStatus,
    STATUS_VARIANT,
} from '@/lib/order-status';

type Props = {
    order: {
        id: string;
        number: string;
        status: OrderStatus;
        status_label: string;
        requester: string | null;
        submitted_on: string;
        delivery: string | null;
        class: string | null;
        pupil_count: number | null;
        reason: string | null;
        total_cents: number;
        cancel_reason: string | null;
        lock_version: number;
    };
    items: {
        id: string;
        name: string;
        quantity: number;
        unit_price_cents: number;
        vat_rate_basis_points: number | null;
        is_free_request: boolean;
        cancelled_quantity: number;
    }[];
    decisions: {
        id: string;
        from: string;
        name: string | null;
        decision: Decision;
        decision_label: string;
        reason: string | null;
        decided_on: string;
    }[];
    budget: BudgetState & { name: string };
    isMyTurn: boolean;
    isMissingApprover: boolean;
    needsSecond: boolean;
    exceeds: boolean;
};

export default function ApprovalPage(props: Props) {
    const { order, decisions, isMyTurn } = props;
    const [decision, setDecision] = useState<Decision | null>(null);
    const facts = [
        ['Bestellt von', order.requester],
        ['Lieferort', order.delivery],
        [
            'Klasse',
            order.class ? `${order.class}, ${order.pupil_count} Kinder` : null,
        ],
        ['Begründung', order.reason],
        ['Grund des Stornos', order.cancel_reason],
    ].filter(([, value]) => value);

    return (
        <AppLayout title={`Bestellung ${order.number}`}>
            <p className="flex flex-wrap items-center gap-2">
                <Badge variant={STATUS_VARIANT[order.status]}>
                    {order.status_label}
                </Badge>
                eingereicht am {day(order.submitted_on)}
            </p>
            {props.isMissingApprover ? (
                <Alert variant="warning" title="Niemand kann entscheiden">
                    Für die nächste Freigabe ist keine weitere Person zuständig.
                    Die Finanzen ordnen jemanden zu.
                </Alert>
            ) : null}
            <dl className="grid max-w-2xl gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                {facts.map(([label, value]) => (
                    <div key={label} className="contents">
                        <dt className="font-semibold">{label}</dt>
                        <dd className="whitespace-pre-line">{value}</dd>
                    </div>
                ))}
            </dl>
            <Items items={props.items} />
            <p className="text-lg font-semibold tabular-nums">
                Total {chf(order.total_cents)} inkl. MWST
            </p>
            <BudgetSection {...props} />
            {decisions.length > 0 ? (
                <section className="flex max-w-2xl flex-col gap-3">
                    <h2 className="text-lg font-semibold">Verlauf</h2>
                    {decisions.map((entry) => (
                        <Alert
                            key={entry.id}
                            variant={DECISION_VARIANT[entry.decision]}
                            title={`${entry.decision_label}, ${entry.from}, ${day(entry.decided_on)}`}
                        >
                            {[entry.name, entry.reason]
                                .filter(Boolean)
                                .join(': ')}
                        </Alert>
                    ))}
                </section>
            ) : null}
            {isMyTurn ? (
                <div className="flex flex-wrap gap-2">
                    <Button onClick={() => setDecision('approved')}>
                        Freigeben
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => setDecision('returned')}
                    >
                        Rückfrage stellen
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => setDecision('rejected')}
                    >
                        Ablehnen
                    </Button>
                </div>
            ) : null}
            {decision ? (
                <DecisionDialog
                    {...props}
                    decision={decision}
                    onClose={() => setDecision(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function Items({ items }: Pick<Props, 'items'>) {
    return (
        <Table scrollLabel="Positionen">
            <TableHeader>
                <TableRow>
                    <TableHead>Artikel</TableHead>
                    <TableHead numeric>Menge</TableHead>
                    <TableHead numeric>Preis je Stück</TableHead>
                    <TableHead numeric>Betrag</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {items.map((item) => (
                    <TableRow key={item.id}>
                        <TableCell>
                            <span className="block">{item.name}</span>
                            {item.is_free_request ? (
                                <Badge variant="outline">Freier Wunsch</Badge>
                            ) : null}
                        </TableCell>
                        <TableCell numeric>
                            {item.quantity}
                            <Cancelled quantity={item.cancelled_quantity} />
                        </TableCell>
                        <TableCell numeric>
                            {chf(item.unit_price_cents)}
                            <span className="block text-sm text-muted-foreground">
                                {item.vat_rate_basis_points === null
                                    ? 'geschätzt'
                                    : `inkl. ${percent(item.vat_rate_basis_points)} MWST`}
                            </span>
                        </TableCell>
                        <TableCell numeric>
                            {chf(
                                (item.quantity - item.cancelled_quantity) *
                                    item.unit_price_cents,
                            )}
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}

function BudgetSection({ budget, exceeds, needsSecond, order }: Props) {
    const rows: [string, number][] = [
        ['Kredit', budget.amount_cents],
        ['Reserviert (freigegeben)', budget.reserved_cents],
        ['Verbraucht', budget.spent_cents],
        ['Verfügbar', budget.available_cents],
        ['Beantragt, mit dieser Bestellung', budget.requested_cents],
    ];

    return (
        <section className="flex max-w-2xl flex-col gap-3">
            <h2 className="text-lg font-semibold">Budget {budget.name}</h2>
            <dl className="divide-y divide-border rounded-lg border border-border">
                {rows.map(([label, cents]) => (
                    <div
                        key={label}
                        className="flex flex-wrap justify-between gap-2 px-4 py-2.5"
                    >
                        <dt>{label}</dt>
                        <dd className="font-medium tabular-nums">
                            {chf(cents)}
                        </dd>
                    </div>
                ))}
            </dl>
            {exceeds ? (
                <Alert variant="warning" title="Das Budget reicht nicht">
                    Die Bestellung ist{' '}
                    {chf(order.total_cents - budget.available_cents)} teurer als
                    der verfügbare Betrag. Freigeben braucht zwei Personen und
                    je einen Grund.
                </Alert>
            ) : null}
            {order.status === 'submitted' && needsSecond && !exceeds ? (
                <p>Für diesen Betrag braucht es zwei Personen.</p>
            ) : null}
        </section>
    );
}

const DIALOGS: Record<
    Decision,
    { title: string; text: string; save: string; field: string }
> = {
    approved: {
        title: 'Bestellung freigeben',
        text: 'Der Betrag ist danach im Budget reserviert.',
        save: 'Freigeben',
        field: 'Grund',
    },
    returned: {
        title: 'Rückfrage stellen',
        text: 'Die Bestellung geht zurück und kann angepasst werden. Danach beginnt die Freigabe von vorn.',
        save: 'Zurückgeben',
        field: 'Was möchten Sie wissen?',
    },
    rejected: {
        title: 'Bestellung ablehnen',
        text: 'Die Bestellung ist damit beendet.',
        save: 'Ablehnen',
        field: 'Grund',
    },
};

function DecisionDialog({
    order,
    needsSecond,
    exceeds,
    decision,
    onClose,
}: Props & { decision: Decision; onClose: () => void }) {
    const { title, text, save, field } = DIALOGS[decision];
    const isOptional = decision === 'approved' && !exceeds;

    return (
        <FormDialog
            title={title}
            description={
                decision === 'approved' && needsSecond
                    ? 'Danach entscheidet noch eine zweite Person.'
                    : text
            }
            url={`/freigaben/${order.id}/entscheid`}
            saveLabel={save}
            onClose={onClose}
            initial={{
                decision,
                reason: '',
                lock_version: order.lock_version,
            }}
        >
            {({ data, errors, set }) => (
                <Field
                    label={isOptional ? `${field} (freiwillig)` : field}
                    hint="Das liest auch, wer bestellt hat. Keine Namen von Kindern, keine Angaben zu Gesundheit oder Förderbedarf."
                    error={errors.reason}
                    required={!isOptional}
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
