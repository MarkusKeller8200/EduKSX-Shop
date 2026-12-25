import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    buttonClasses,
    EmptyState,
    Pagination,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { FileCheck } from '@eduksx/ui/lucide';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';

type Row = {
    id: string;
    number: string;
    budget: string | null;
    closed_on: string;
    filed_on: string | null;
};

const URL = '/budgets/belege';

export default function VouchersPage({
    orders,
    page,
    pageCount,
}: {
    orders: Row[];
    page: number;
    pageCount: number;
}) {
    return (
        <AppLayout
            title="Bestellbelege"
            lead="Legen Sie den Beleg zur Rechnung. Er nennt die Personen, die freigegeben haben; jeder Abruf wird protokolliert. Nach «Ist abgelegt» ändert niemand mehr den Rechnungsbetrag."
        >
            {orders.length === 0 ? (
                <EmptyState
                    icon={<FileCheck />}
                    title="Noch keine Belege"
                    description="Ein Beleg entsteht, sobald eine Bestellung abgeschlossen ist."
                />
            ) : (
                <Table scrollLabel="Abgeschlossene Bestellungen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Bestellung</TableHead>
                            <TableHead>Budget</TableHead>
                            <TableHead>Abgeschlossen</TableHead>
                            <TableHead>Beleg</TableHead>
                            <TableHead>Aktion</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {orders.map((order) => (
                            <TableRow key={order.id}>
                                <TableCell>{order.number}</TableCell>
                                <TableCell>{order.budget}</TableCell>
                                <TableCell>{day(order.closed_on)}</TableCell>
                                <TableCell>
                                    <Badge
                                        variant={
                                            order.filed_on
                                                ? 'success'
                                                : 'warning'
                                        }
                                    >
                                        {order.filed_on
                                            ? `Abgelegt am ${day(order.filed_on)}`
                                            : 'Noch nicht abgelegt'}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <span className="flex flex-wrap gap-2">
                                        <a
                                            href={`${URL}/${order.id}/pdf`}
                                            download
                                            aria-label={`Beleg ${order.number} als PDF`}
                                            className={buttonClasses({
                                                variant: 'outline',
                                                size: 'sm',
                                            })}
                                        >
                                            PDF
                                        </a>
                                        {order.filed_on ? null : (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                aria-label={`Beleg ${order.number} ist abgelegt`}
                                                onClick={() =>
                                                    router.post(
                                                        `${URL}/${order.id}/abgelegt`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Ist abgelegt
                                            </Button>
                                        )}
                                    </span>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            {pageCount > 1 ? (
                <Pagination
                    page={page}
                    pageCount={pageCount}
                    onPageChange={(seite) => router.get(URL, { seite })}
                />
            ) : null}
        </AppLayout>
    );
}
