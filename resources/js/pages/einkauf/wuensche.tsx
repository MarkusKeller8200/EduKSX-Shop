import { router } from '@inertiajs/react';
import {
    Button,
    EmptyState,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Sparkles } from '@eduksx/ui/lucide';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';

type Row = {
    id: string;
    number: string;
    submitted_on: string;
    delivery: string | null;
    open_count: number;
};

export default function RequestsPage({ orders }: { orders: Row[] }) {
    return (
        <AppLayout
            title="Freie Wünsche"
            lead="Ergänzen Sie Artikel und Preis. Danach geht die Bestellung zur Freigabe."
        >
            {orders.length === 0 ? (
                <EmptyState
                    icon={<Sparkles />}
                    title="Nichts zu ergänzen"
                    description="Hier erscheinen Bestellungen mit einem Artikel, den es im Katalog nicht gibt."
                />
            ) : (
                <Table scrollLabel="Bestellungen mit freien Wünschen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Bestellung</TableHead>
                            <TableHead>Eingereicht</TableHead>
                            <TableHead>Lieferort</TableHead>
                            <TableHead>Offene Wünsche</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {orders.map((order) => (
                            <TableRow key={order.id}>
                                <TableCell>{order.number}</TableCell>
                                <TableCell>{day(order.submitted_on)}</TableCell>
                                <TableCell>{order.delivery}</TableCell>
                                <TableCell>{order.open_count}</TableCell>
                                <TableCell>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Bestellung ${order.number} öffnen`}
                                        onClick={() =>
                                            router.get(
                                                `/einkauf/wuensche/${order.id}`,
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
