<?php

namespace App\Orders;

use App\Enums\Decision;
use App\Models\Order;
use App\Models\OrderDecision;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierInvoice;
use App\Support\InstanceSettings;
use App\Support\PdfDocument;
use Carbon\CarbonImmutable;

/** Bestellung an den Lieferanten und Bestellbeleg für die Finanzen; beide entstehen beim Abruf und werden nie gespeichert. */
final class PurchasingPdf
{
    /** An den Lieferanten: Schule, Lieferadresse, Nummern und Positionen; keine Namen, Klassen, Budgets oder Begründungen. */
    public static function purchaseOrder(PurchaseOrder $purchase): string
    {
        $purchase->load(['supplier', 'items.orderItem.product:id,article_number', 'items.orderItem.order.deliveryUnit']);
        $pdf = new PdfDocument("Bestellung {$purchase->number}");
        $pdf->paragraph(self::school($purchase->organization_id), 11, true)->paragraph(InstanceSettings::imprint()['address'])->space(14)
            ->paragraph($purchase->supplier->name)->space(14)
            ->heading("Bestellung {$purchase->number}")
            ->paragraph('Datum: '.self::day($purchase->ordered_on));
        foreach (['Unsere Kundennummer' => $purchase->supplier->customer_number, 'Ihre Referenz' => $purchase->supplier_reference] as $label => $value) {
            if ($value !== null) {
                $pdf->paragraph("{$label}: {$value}");
            }
        }
        $lines = $purchase->items->filter(fn (PurchaseOrderItem $line): bool => $line->activeQuantity() > 0);
        foreach ($lines->groupBy(fn (PurchaseOrderItem $line): string => $line->orderItem->order->deliveryUnit->name ?? 'Schule')->sortKeys() as $place => $group) {
            $pdf->subheading("Lieferort: {$place}");
            // gleiche Artikel verschiedener Bestellungen erscheinen als eine Zeile
            $rows = $group->groupBy(fn (PurchaseOrderItem $line): string => json_encode([$line->orderItem->product_id, $line->orderItem->name, $line->unit_price_cents], JSON_THROW_ON_ERROR))->map(function ($same): array {
                $line = $same->firstOrFail();
                $quantity = (int) $same->sum(fn (PurchaseOrderItem $l): int => $l->activeQuantity());

                return [$line->orderItem->product->article_number ?? '', $line->orderItem->name, (string) $quantity, self::chf($line->unit_price_cents), self::chf($quantity * $line->unit_price_cents)];
            });
            $pdf->table([['Artikelnummer', 18, false], ['Artikel', 40, false], ['Menge', 10, true], ['Preis', 15, true], ['Betrag', 17, true]], array_values($rows->all()));
        }
        $total = (int) $lines->sum(fn (PurchaseOrderItem $line): int => $line->activeQuantity() * $line->unit_price_cents);

        return $pdf->paragraph('Total: CHF '.self::chf($total).' inkl. MWST', 11, true)->space(8)
            ->paragraph("Bitte geben Sie auf Lieferschein und Rechnung die Nummer {$purchase->number} an.")->output();
    }

    /** Für die Ablage bei der Rechnung: Positionen, Beträge, Budget und Freigaben mit Namen, ohne Begründungen und Klasse. */
    public static function voucher(Order $order): string
    {
        $order->load(['items.purchase.purchaseOrder.supplier', 'items.purchase.purchaseOrder.invoices', 'budget.unit', 'decisions.decider:id,organization_id,name']);
        $budget = $order->budget ?? throw new \LogicException('Bestellung ohne Budget');
        $pdf = new PdfDocument("Bestellbeleg {$order->number}");
        $pdf->paragraph(self::school($order->organization_id), 11, true)->space(10)
            ->heading("Bestellbeleg {$order->number}")
            ->paragraph("Budget: {$budget->name} ({$budget->unit->unit_type->label()} {$budget->unit->name})");
        if ($budget->account_code !== null) {
            $pdf->paragraph("Konto: {$budget->account_code}");
        }
        $pdf->paragraph('Eingereicht: '.self::instant($order->submitted_at))->paragraph('Abgeschlossen: '.self::instant($order->closed_at));

        $items = $order->items->filter(fn (OrderItem $item): bool => $item->activeQuantity() > 0);
        $price = fn (OrderItem $item): int => $item->purchase->unit_price_cents ?? $item->unit_price_cents;
        $pdf->subheading('Positionen')->table(
            [['Artikel', 38, false], ['Einkauf', 18, false], ['Menge', 10, true], ['Preis', 16, true], ['Betrag', 18, true]],
            array_values($items->map(fn (OrderItem $item): array => [$item->name, $item->purchase->purchaseOrder->number ?? '', (string) $item->activeQuantity(), self::chf($price($item)), self::chf($item->activeQuantity() * $price($item))])->all()),
        )->paragraph('Total der Positionen: CHF '.self::chf((int) $items->sum(fn (OrderItem $item): int => $item->activeQuantity() * $price($item))).' inkl. MWST', 10, true);

        $purchases = $items->map(fn (OrderItem $item): ?PurchaseOrder => $item->purchase?->purchaseOrder)->filter()->unique('id');
        $invoices = $purchases->flatMap(fn (PurchaseOrder $purchase) => $purchase->invoices->where('budget_id', $budget->id)->map(fn (SupplierInvoice $invoice): array => [$purchase->supplier->name, $purchase->number, $invoice->invoice_number, self::day($invoice->invoiced_on), self::chf($invoice->amount_cents)]));
        $pdf->subheading('Rechnungen')->table([['Lieferant', 30, false], ['Einkauf', 18, false], ['Rechnung', 20, false], ['Datum', 14, false], ['Betrag', 18, true]], array_values($invoices->all()))
            ->paragraph('Der Rechnungsbetrag gilt für alle Bestellungen dieses Budgets im selben Einkauf.', 9);

        $approvals = $order->decisions->filter(fn (OrderDecision $d): bool => $d->round === $order->round && $d->decision === Decision::Approved);

        return $pdf->subheading('Freigaben')->table(
            [['Name', 34, false], ['Funktion', 28, false], ['Zeitpunkt', 20, false], ['Betrag', 18, true]],
            array_values($approvals->map(fn (OrderDecision $d): array => [$d->decider->name ?? 'Name entfernt', $d->level->label(), self::instant($d->created_at), self::chf($d->amount_cents)])->all()),
        )->output();
    }

    private static function school(string $organizationId): string
    {
        return (string) Organization::query()->whereKey($organizationId)->value('name');
    }

    private static function chf(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '’');
    }

    private static function day(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d.m.Y');
    }

    private static function instant(?CarbonImmutable $time): string
    {
        return $time?->setTimezone((string) config('shop.timezone'))->format('d.m.Y, H:i') ?? '';
    }
}
