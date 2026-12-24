import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    EmptyState,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { ReceiptText } from '@eduksx/ui/lucide';
import AppLayout from '@/layouts/app-layout';
import { chf, day } from '@/lib/format';
import { type OrderStatus, STATUS_VARIANT } from '@/lib/order-status';

type Row = {
    id: string;
    number: string;
    submitted_on: string;
    summary: string;
    budget: string | null;
    class: string | null;
    total_cents: number;
    status: OrderStatus;
    status_label: string;
};

export default function OrdersPage({ orders }: { orders: Row[] }) {
    return (
        <AppLayout
            title="Meine Bestellungen"
            lead="Nur Ihre eigenen Bestellungen, die neueste zuerst."
        >
            {orders.length === 0 ? (
                <EmptyState
                    icon={<ReceiptText />}
                    title="Noch keine Bestellungen"
                    description="Legen Sie im Katalog Artikel in den Warenkorb und reichen Sie ihn ein."
                    action={
                        <Button onClick={() => router.get('/katalog')}>
                            Zum Katalog
                        </Button>
                    }
                />
            ) : (
                <Table scrollLabel="Meine Bestellungen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nummer</TableHead>
                            <TableHead>Eingereicht</TableHead>
                            <TableHead>Inhalt</TableHead>
                            <TableHead>Budget</TableHead>
                            <TableHead className="text-right">Betrag</TableHead>
                            <TableHead>Stand</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {orders.map((order) => (
                            <TableRow key={order.id}>
                                <TableCell>{order.number}</TableCell>
                                <TableCell>{day(order.submitted_on)}</TableCell>
                                <TableCell>
                                    <span className="line-clamp-2">
                                        {order.summary}
                                    </span>
                                    {order.class ? (
                                        <span className="block text-sm text-muted-foreground">
                                            Klasse {order.class}
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell>{order.budget}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {chf(order.total_cents)}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        variant={STATUS_VARIANT[order.status]}
                                    >
                                        {order.status_label}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Bestellung ${order.number} öffnen`}
                                        onClick={() =>
                                            router.get(
                                                `/bestellungen/${order.id}`,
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
            )}
        </AppLayout>
    );
}
