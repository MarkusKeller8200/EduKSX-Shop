import type { AlertVariant, BadgeVariant } from '@eduksx/ui';

export type OrderStatus =
    | 'draft'
    | 'completing'
    | 'submitted'
    | 'returned'
    | 'withdrawn'
    | 'rejected'
    | 'approved';

export type Decision = 'approved' | 'returned' | 'rejected';

/** Stand eines Budgets in Rappen, vom Server berechnet. */
export type BudgetState = Record<
    | 'amount_cents'
    | 'requested_cents'
    | 'reserved_cents'
    | 'spent_cents'
    | 'available_cents',
    number
>;

/** Farbe je Zustand; der Text kommt vom Server. */
export const STATUS_VARIANT: Record<OrderStatus, BadgeVariant> = {
    draft: 'outline',
    completing: 'info',
    submitted: 'info',
    returned: 'warning',
    withdrawn: 'outline',
    rejected: 'destructive',
    approved: 'success',
};

export const DECISION_VARIANT: Record<Decision, AlertVariant> = {
    approved: 'success',
    returned: 'info',
    rejected: 'destructive',
};
