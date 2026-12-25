<?php

namespace App\Http\Controllers\Budget;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Orders\PurchasingPdf;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Spreadsheet\Download;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Bestellbelege abgeschlossener Bestellungen (KONZEPT-SHOP Kapitel 6). Die Liste nennt keine Personen; jeder Abruf steht im Protokoll. */
class VouchersController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(): Response
    {
        $orders = Order::query()->where('status', OrderStatus::Closed)->with('budget:id,name')
            ->orderByRaw('voucher_filed_at is not null')->orderByDesc('closed_at')->orderByDesc('id')->paginate(self::PER_PAGE, pageName: 'seite');
        $day = fn ($time): ?string => $time?->setTimezone((string) config('shop.timezone'))->toDateString();

        return Inertia::render('budgets/belege', [
            'orders' => array_map(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'budget' => $order->budget?->name,
                'closed_on' => $day($order->closed_at),
                'filed_on' => $day($order->voucher_filed_at),
            ], $orders->items()),
            'page' => $orders->currentPage(),
            'pageCount' => $orders->lastPage(),
        ]);
    }

    public function pdf(string $id): HttpResponse
    {
        $order = Order::query()->where('status', OrderStatus::Closed)->findOrFail($id);
        $pdf = PurchasingPdf::voucher($order);
        LocalLogin::log('order.voucher_exported', $order->organization_id, new Actor('user', $this->me()->id), ['order_id' => $order->id]);

        return Download::file($pdf, 'application/pdf', "bestellbeleg-{$order->number}.pdf");
    }

    /** Der Beleg liegt bei der Rechnung; danach ändert niemand mehr den Rechnungsbetrag. */
    public function file(string $id): RedirectResponse
    {
        $order = DB::transaction(function () use ($id): Order {
            $order = Order::query()->where('status', OrderStatus::Closed)->whereNull('voucher_filed_at')->lockForUpdate()->findOrFail($id);
            $order->update(['voucher_filed_at' => now()]);

            return $order;
        });

        return redirect()->route('budgets.vouchers')->with('status', "Beleg {$order->number} ist abgelegt.");
    }
}
