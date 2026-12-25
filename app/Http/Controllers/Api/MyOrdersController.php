<?php

namespace App\Http\Controllers\Api;

use App\Api\Idempotency;
use App\Api\OrderPresenter;
use App\Enums\OrderStatus;
use App\Enums\UnitType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Orders\Ordering;
use App\Orders\OrderRules;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidationValidator;
use UnexpectedValueException;

/** Eigene Bestellungen über die API (KONZEPT-SHOP Kapitel 7). Der Warenkorb gehört nicht dazu. */
class MyOrdersController extends Controller
{
    private const array FIELDS = ['budget_id', 'delivery_unit_id', 'class_unit_id', 'pupil_count', 'reason', 'total_cents', 'items'];

    private const array ITEM_FIELDS = ['product_id', 'name', 'unit_price_cents', 'quantity', 'per_pupil', 'spare_quantity'];

    private const int MAX_ITEMS = 100;

    public function index(Request $request): JsonResponse
    {
        $this->rejectUnknown(array_keys($request->query()), ['cursor', 'limit', 'sort']);

        try {
            return new JsonResponse(CursorPagination::paginate($this->orders()->with('items'), $request, ['submitted_at'], '-submitted_at,-id', OrderPresenter::summary(...)));
        } catch (QueryException|UnexpectedValueException $e) {
            // ein selbst gebauter Cursor mit falschen Werten
            throw $request->filled('cursor') ? ProblemException::common(422, 'invalid_cursor', 'Der Cursor ist ungültig.') : $e;
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->rejectUnknown(array_keys($request->query()), []);
        $order = $this->orders()->find($id) ?? throw ProblemException::common(404, 'not_found', 'Diese Bestellung gibt es nicht.');

        return ETag::withModel(new JsonResponse(['data' => OrderPresenter::detail($order)]), $order);
    }

    /** Erfassen und gleich einreichen, mit demselben Betrag wie gesehen (`total_cents`). */
    public function store(Request $request): JsonResponse
    {
        return Idempotency::run($request, $this->me(), function () use ($request): Order {
            $data = $this->validated($request);
            $products = OrderRules::availableProducts()->whereKey(array_filter(array_column($data['items'], 'product_id')))->get()->keyBy('id');
            $items = [];
            $errors = [];
            foreach ($data['items'] as $index => $item) {
                $product = isset($item['product_id']) ? $products->get(strtolower($item['product_id'])) : null;
                if (isset($item['product_id']) && $product === null) {
                    $errors["items.{$index}.product_id"] = 'Diesen Artikel gibt es im Katalog nicht.';
                }
                $items[] = $this->item($item, $product);
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            return Ordering::place($this->me(), [
                'budget_id' => $data['budget_id'],
                'delivery_unit_id' => $data['delivery_unit_id'],
                'class_unit_id' => $data['class_unit_id'] ?? null,
                'pupil_count' => $data['pupil_count'] ?? null,
                'reason' => $data['reason'],
            ], $items, $data['total_cents']);
        }, fn (Order $order): array => ['data' => OrderPresenter::detail($order)]);
    }

    /** @return Builder<Order> */
    private function orders(): Builder
    {
        return Order::query()->ownedBy($this->me())->where('status', '<>', OrderStatus::Draft);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{product: Product|null, name: string|null, unit_price_cents: int|null, quantity: int, per_pupil: int|null, spare_quantity: int|null}
     */
    private function item(array $item, ?Product $product): array
    {
        $perPupil = $item['per_pupil'] ?? null;

        return [
            'product' => $product,
            'name' => $item['name'] ?? null,
            'unit_price_cents' => $item['unit_price_cents'] ?? null,
            'quantity' => $item['quantity'] ?? 1,
            'per_pupil' => $perPupil,
            'spare_quantity' => $perPupil === null ? null : ($item['spare_quantity'] ?? 0),
        ];
    }

    /** @return array{budget_id: string, delivery_unit_id: string, class_unit_id?: string|null, pupil_count?: int|null, reason: string, total_cents: int, items: list<array<string, mixed>>} */
    private function validated(Request $request): array
    {
        $body = $request->json()->all();
        $this->rejectUnknown(array_keys($body), self::FIELDS);
        foreach (is_array($body['items'] ?? null) ? $body['items'] : [] as $index => $item) {
            $this->rejectUnknown(is_array($item) ? array_keys($item) : [], self::ITEM_FIELDS, "items.{$index}.");
        }

        /** @var array{budget_id: string, delivery_unit_id: string, class_unit_id?: string|null, pupil_count?: int|null, reason: string, total_cents: int, items: list<array<string, mixed>>} */
        return Validator::make($body, [
            'budget_id' => ['required', 'bail', OrderRules::budget()],
            'delivery_unit_id' => ['required', 'bail', OrderRules::unit(UnitType::SchoolHouse)],
            'class_unit_id' => ['nullable', 'bail', 'required_with:pupil_count', OrderRules::unit(UnitType::SchoolClass)],
            'pupil_count' => ['nullable', 'required_with:class_unit_id', 'integer:strict', 'between:1,500'],
            'reason' => ['required', 'string', 'max:500'],
            'total_cents' => ['required', 'integer:strict', 'min:0'],
            'items' => ['required', 'bail', 'array', 'list', 'max:'.self::MAX_ITEMS],
            'items.*' => ['bail', 'required', 'array'],
            'items.*.product_id' => ['nullable', 'uuid'],
            'items.*.name' => ['nullable', 'string', 'max:200'],
            'items.*.unit_price_cents' => ['nullable', 'integer:strict', 'between:0,100000000'],
            'items.*.quantity' => ['nullable', 'integer:strict', 'between:1,'.OrderItem::MAX_QUANTITY],
            'items.*.per_pupil' => ['nullable', 'integer:strict', 'between:1,100'],
            'items.*.spare_quantity' => ['nullable', 'integer:strict', 'between:0,1000'],
        ], [], ['budget_id' => 'Budget', 'delivery_unit_id' => 'Lieferort', 'class_unit_id' => 'Klasse', 'pupil_count' => 'Anzahl Kinder', 'reason' => 'Begründung', 'total_cents' => 'Betrag', 'items' => 'Positionen'])->after(function (ValidationValidator $validator) use ($body): void {
            if ($validator->errors()->isEmpty()) {
                foreach ($body['items'] as $index => $item) {
                    foreach ($this->itemErrors($item, isset($body['class_unit_id'])) as $field => $message) {
                        $validator->errors()->add("items.{$index}.{$field}", $message);
                    }
                }
            }
        })->validate();
    }

    /**
     * Entweder Artikel oder freier Wunsch mit Preis; entweder feste Menge oder Stück je Kind.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, string>
     */
    private function itemErrors(array $item, bool $hasClass): array
    {
        $isWish = isset($item['name']);
        $isPerPupil = isset($item['per_pupil']);

        return array_filter([
            'product_id' => $isWish === isset($item['product_id']) ? 'Bitte entweder product_id oder name angeben.' : null,
            'unit_price_cents' => $isWish !== isset($item['unit_price_cents']) ? 'Der Preis gehört genau dann dazu, wenn es ein freier Wunsch ist.' : null,
            'quantity' => $isPerPupil === isset($item['quantity']) ? 'Bitte entweder quantity oder per_pupil angeben.' : null,
            'per_pupil' => $isPerPupil && ! $hasClass ? 'Stück je Kind geht nur mit class_unit_id und pupil_count.' : null,
            'spare_quantity' => ! $isPerPupil && isset($item['spare_quantity']) ? 'Eine Reserve gibt es nur mit per_pupil.' : null,
        ]);
    }

    /**
     * Unbekannte Felder und Parameter ablehnen statt übergehen (API-Standard A2).
     *
     * @param  list<int|string>  $given
     * @param  list<string>  $known
     */
    private function rejectUnknown(array $given, array $known, string $prefix = ''): void
    {
        $unknown = array_diff(array_map(strval(...), $given), $known);
        if ($unknown !== []) {
            throw ValidationException::withMessages(array_fill_keys(array_map(fn (string $field): string => $prefix.$field, $unknown), 'Dieses Feld gibt es nicht.'));
        }
    }
}
