import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    EmptyState,
    Field,
    Input,
    NativeSelect,
    Pagination,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Stamp } from '@eduksx/ui/lucide';
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { chf, day } from '@/lib/format';
import { type OrderStatus, STATUS_VARIANT } from '@/lib/order-status';

type Row = {
    id: string;
    number: string;
    requester: string | null;
    budget: string | null;
    submitted_on: string;
    total_cents: number;
    status: OrderStatus;
    status_label: string;
    is_my_turn: boolean;
    is_overdue: boolean;
};

type Props = {
    open: Row[];
    earlier: Row[];
    page: number;
    pageCount: number;
    overdueDays: number;
};

export default function ApprovalsPage({
    open,
    earlier,
    page,
    pageCount,
    overdueDays,
}: Props) {
    const [isErasing, setIsErasing] = useState(false);

    return (
        <AppLayout
            title="Freigaben"
            lead="Bestellungen für die Budgets, für die Sie heute zuständig sind. Ihre eigenen gibt jemand anderes frei."
        >
            <section className="flex flex-col gap-3">
                <h2 className="text-lg font-semibold">Wartet auf Freigabe</h2>
                {open.length === 0 ? (
                    <EmptyState
                        icon={<Stamp />}
                        title="Nichts freizugeben"
                        description="Hier erscheinen Bestellungen, sobald sie jemand einreicht."
                    />
                ) : (
                    <>
                        <p>
                            «Überfällig» heisst: wartet seit {overdueDays}{' '}
                            Arbeitstagen oder länger.
                        </p>
                        <Orders label="Wartet auf Freigabe" rows={open} />
                    </>
                )}
            </section>
            {earlier.length > 0 ? (
                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">Frühere</h2>
                    <Orders label="Frühere Bestellungen" rows={earlier} />
                    <Pagination
                        page={page}
                        pageCount={pageCount}
                        onPageChange={(next) =>
                            router.get('/freigaben', { seite: next })
                        }
                        label="Seiten der früheren Bestellungen"
                    />
                </section>
            ) : null}
            <section className="flex max-w-prose flex-col items-start gap-3">
                <h2 className="text-lg font-semibold">Text entfernen</h2>
                <p>
                    Steht in einem Text etwas über ein Kind oder über die
                    Gesundheit, entfernen Sie ihn hier. Sie brauchen dazu nur
                    die Bestellnummer.
                </p>
                <Button variant="outline" onClick={() => setIsErasing(true)}>
                    Text entfernen
                </Button>
            </section>
            {isErasing ? (
                <FormDialog
                    title="Text entfernen"
                    description="Der Text ist danach in dieser Bestellung für alle weg und lässt sich nicht zurückholen. Wurde sie nochmals bestellt, entfernen Sie ihn auch dort."
                    url="/freigaben/text-entfernen"
                    saveLabel="Entfernen"
                    onClose={() => setIsErasing(false)}
                    initial={{ number: '', text: '' }}
                >
                    {({ data, errors, set }) => (
                        <>
                            <Field
                                label="Bestellnummer"
                                hint="Zum Beispiel 2026-0001."
                                error={errors.number}
                                required
                            >
                                <Input
                                    maxLength={20}
                                    value={data.number}
                                    onChange={(e) =>
                                        set('number', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Welcher Text?"
                                error={errors.text}
                                required
                            >
                                <NativeSelect
                                    placeholder="Bitte wählen"
                                    value={data.text}
                                    onChange={(e) =>
                                        set('text', e.target.value)
                                    }
                                >
                                    <option value="reason">
                                        Begründung der Bestellung
                                    </option>
                                    <option value="wishes">
                                        Texte der freien Wünsche
                                    </option>
                                    <option value="decisions">
                                        Gründe von Rückfragen, Entscheiden und
                                        Storno
                                    </option>
                                </NativeSelect>
                            </Field>
                        </>
                    )}
                </FormDialog>
            ) : null}
        </AppLayout>
    );
}

function Orders({ label, rows }: { label: string; rows: Row[] }) {
    return (
        <Table scrollLabel={label}>
            <TableHeader>
                <TableRow>
                    <TableHead>Nummer</TableHead>
                    <TableHead>Eingereicht</TableHead>
                    <TableHead>Von</TableHead>
                    <TableHead>Budget</TableHead>
                    <TableHead numeric>Betrag</TableHead>
                    <TableHead>Stand</TableHead>
                    <TableHead>Aktion</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((row) => (
                    <TableRow key={row.id}>
                        <TableCell>{row.number}</TableCell>
                        <TableCell>{day(row.submitted_on)}</TableCell>
                        <TableCell>{row.requester}</TableCell>
                        <TableCell>{row.budget}</TableCell>
                        <TableCell numeric>{chf(row.total_cents)}</TableCell>
                        <TableCell>
                            <span className="flex flex-wrap gap-2">
                                <Badge
                                    variant={
                                        row.is_my_turn
                                            ? 'warning'
                                            : STATUS_VARIANT[row.status]
                                    }
                                >
                                    {row.is_my_turn
                                        ? 'Wartet auf Sie'
                                        : row.status === 'submitted'
                                          ? 'Wartet auf andere'
                                          : row.status_label}
                                </Badge>
                                {row.is_overdue ? (
                                    <Badge variant="destructive">
                                        Überfällig
                                    </Badge>
                                ) : null}
                            </span>
                        </TableCell>
                        <TableCell>
                            <Button
                                variant="outline"
                                size="sm"
                                aria-label={`Bestellung ${row.number} öffnen`}
                                onClick={() =>
                                    router.get(`/freigaben/${row.id}`)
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
