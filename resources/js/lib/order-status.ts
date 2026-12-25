import type { BadgeVariant } from '@eduksx/ui';

export type OrderStatus =
    | 'draft'
    | 'completing'
    | 'submitted'
    | 'returned'
    | 'withdrawn';

/** Farbe je Zustand; der Text kommt vom Server. */
export const STATUS_VARIANT: Record<OrderStatus, BadgeVariant> = {
    draft: 'outline',
    completing: 'info',
    submitted: 'info',
    returned: 'warning',
    withdrawn: 'outline',
};
