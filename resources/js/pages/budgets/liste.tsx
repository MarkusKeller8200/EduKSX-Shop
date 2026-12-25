import { usePage } from '@inertiajs/react';
import {
    Badge,
    buttonClasses,
    EmptyState,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plus, Wallet } from '@eduksx/ui/lucide';
import InertiaLinks from '@/components/inertia-links';
import AppLayout from '@/layouts/app-layout';
import { chf, day } from '@/lib/format';
import type { BudgetState } from '@/lib/order-status';
import type { SharedProps } from '@/types/shared';

type Budget = BudgetState & {
    id: string;
    name: string;
    unit: string;
    account_code: string | null;
    valid_from: string;
    valid_until: string;
    /** nur für die Finanzen, sonst null */
    approver_count: number | null;
    is_over: boolean;
};

const AMOUNTS = [
    'amount_cents',
    'requested_cents',
    'reserved_cents',
    'spent_cents',
    'available_cents',
] as const;

export default function BudgetsPage({
    budgets,
    minApprovers,
}: {
    budgets: Budget[];
    minApprovers: number;
}) {
    const can = usePage<SharedProps>().props.user?.can ?? {};
    const seesAll = can['budgets.read'] ?? false;
    const canWrite = can['budgets.write'] ?? false;

    return (
        <AppLayout
            title="Budgets"
            lead={
                seesAll
                    ? 'Kredite der Schulhäuser und Fachschaften und wie viele Personen freigeben.'
                    : 'Budgets, für die Sie heute zuständig sind.'
            }
        >
            <InertiaLinks className="flex flex-col gap-6">
                {canWrite ? (
                    <a
                        href="/budgets/neu"
                        className={buttonClasses({ className: 'self-start' })}
                    >
                        <Plus aria-hidden className="size-4" />
                        Budget anlegen
                    </a>
                ) : null}
                {budgets.length === 0 ? (
                    <EmptyState
                        icon={<Wallet />}
                        title="Noch keine Budgets"
                        description={
                            canWrite
                                ? 'Legen Sie zuerst Schulhäuser und Fachschaften an, danach die Budgets.'
                                : undefined
                        }
                    />
                ) : (
                    <>
                        <p className="max-w-prose">
                            «Beantragt» wartet noch auf eine Freigabe.
                            «Reserviert» ist freigegeben. «Verfügbar» ist der
                            Kredit ohne Reserviertes und Verbrauchtes.
                        </p>
                        <Table scrollLabel="Budgets">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Budget</TableHead>
                                    <TableHead>Gehört zu</TableHead>
                                    <TableHead>Periode</TableHead>
                                    <TableHead numeric>Kredit</TableHead>
                                    <TableHead numeric>Beantragt</TableHead>
                                    <TableHead numeric>Reserviert</TableHead>
                                    <TableHead numeric>Verbraucht</TableHead>
                                    <TableHead numeric>Verfügbar</TableHead>
                                    {seesAll ? (
                                        <TableHead>Freigebende</TableHead>
                                    ) : null}
                                    {canWrite ? (
                                        <TableHead>Aktion</TableHead>
                                    ) : null}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {budgets.map((budget) => (
                                    <TableRow key={budget.id}>
                                        <TableCell>
                                            {budget.name}
                                            {budget.account_code ? (
                                                <span className="block text-sm text-muted-foreground">
                                                    Konto {budget.account_code}
                                                </span>
                                            ) : null}
                                        </TableCell>
                                        <TableCell>{budget.unit}</TableCell>
                                        <TableCell>
                                            {day(budget.valid_from)} bis{' '}
                                            {day(budget.valid_until)}
                                        </TableCell>
                                        {AMOUNTS.map((key) => (
                                            <TableCell key={key} numeric>
                                                {chf(budget[key])}
                                            </TableCell>
                                        ))}
                                        {budget.approver_count ===
                                        null ? null : (
                                            <TableCell>
                                                <Approvers
                                                    count={
                                                        budget.approver_count
                                                    }
                                                    isEnough={
                                                        budget.is_over ||
                                                        budget.approver_count >=
                                                            minApprovers
                                                    }
                                                />
                                            </TableCell>
                                        )}
                                        {canWrite ? (
                                            <TableCell>
                                                <a
                                                    href={`/budgets/${budget.id}`}
                                                    aria-label={`${budget.name} öffnen`}
                                                    className={buttonClasses({
                                                        variant: 'outline',
                                                        size: 'sm',
                                                    })}
                                                >
                                                    Öffnen
                                                </a>
                                            </TableCell>
                                        ) : null}
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </>
                )}
            </InertiaLinks>
        </AppLayout>
    );
}

function Approvers({ count, isEnough }: { count: number; isEnough: boolean }) {
    const text = count === 1 ? '1 Person' : `${count} Personen`;

    return isEnough ? text : <Badge variant="warning">{text}, zu wenig</Badge>;
}
