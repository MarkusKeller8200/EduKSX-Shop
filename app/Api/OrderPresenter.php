<?php

namespace App\Api;

use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;

/**
 * Felder einer eigenen Bestellung in der API (API-Standard C4). Wie in der Oberfläche ohne Namen der Entscheidenden und
 * ohne Preise des Lieferanten.
 */
final class OrderPresenter
{
    /** @return array<string, mixed> */
    public static function summary(Order $order): array
    {
        return [
            ...$order->only(['id', 'number']),
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'submitted_at' => self::instant($order->submitted_at),
            ...$order->only(['budget_id', 'delivery_unit_id', 'class_unit_id']),
            'item_count' => $order->items->count(),
            'total_cents' => $order->totalCents(),
            'currency' => 'CHF',
            'lock_version' => $order->lock_version,
        ];
    }

    /** @return array<string, mixed> */
    public static function detail(Order $order): array
    {
        $order->loadMissing(['items.purchase.receipts', 'items.purchase.orderItem', 'decisions']);

        return [
            ...self::summary($order),
            ...$order->only(['pupil_count', 'reason', 'cancel_reason']),
            'items' => array_values($order->items->map(fn (OrderItem $item): array => [
                ...$item->only(['id', 'product_id', 'name', 'quantity', 'per_pupil', 'spare_quantity', 'unit_price_cents', 'vat_rate_basis_points', 'is_free_request', 'cancelled_quantity']),
                'received_quantity' => $item->purchase?->receivedQuantity() ?? 0,
            ])->all()),
            'decisions' => array_values($order->decisions->map(fn (OrderDecision $decision): array => [
                'level' => $decision->level->value,
                'level_label' => $decision->level->label(),
                'decision' => $decision->decision->value,
                'decision_label' => $decision->decision->label(),
                'reason' => $decision->reason,
                // nur der Tag: Wann jemand gearbeitet hat, geht die bestellende Person nichts an
                'decided_on' => $decision->created_at->setTimezone((string) config('shop.timezone'))->toDateString(),
            ])->all()),
        ];
    }

    private static function instant(?CarbonImmutable $time): ?string
    {
        return $time?->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
