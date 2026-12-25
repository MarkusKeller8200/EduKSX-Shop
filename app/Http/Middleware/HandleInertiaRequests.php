<?php

namespace App\Http\Middleware;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\User;
use App\Orders\Approvals;
use App\Orders\Purchasing;
use App\Support\CurrentUser;
use App\Support\Footer;
use Closure;
use EduKSX\Core\Access\Abilities;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern, damit «Zurück» nach dem Abmelden nichts zeigt. */
    public function handle(Request $request, Closure $next): Response
    {
        $isSignedIn = CurrentUser::get() !== null;
        $response = parent::handle($request, $next);
        if ($isSignedIn) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = CurrentUser::get();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'user' => $user === null ? null : fn (): array => $this->user($user),
            'counts' => $user === null ? null : fn (): array => $this->counts($user),
            'footer' => fn (): array => Footer::props(),
            'status' => fn () => $request->hasSession() ? $request->session()->get('status') : null,
        ];
    }

    /**
     * Zähler der Seitenleiste, bis es Benachrichtigungen gibt (KONZEPT-SHOP Kapitel 7).
     *
     * @return array{cart: int, returned: int, requests: int, purchasing: int, approvals: int}
     */
    private function counts(User $user): array
    {
        return [
            'cart' => OrderItem::query()->whereHas('order', fn (Builder $q): Builder => $q->ownedBy($user)->where('status', OrderStatus::Draft))->count(),
            'returned' => Order::query()->ownedBy($user)->where('status', OrderStatus::Returned)->count(),
            'requests' => $user->can('free_requests.write') ? Order::query()->where('status', OrderStatus::Completing)->count() : 0,
            'purchasing' => $user->can('purchasing.write') ? Purchasing::openItems()->count() : 0,
            'approvals' => $user->can('budget_orders.decide') ? Approvals::countFor($user) : 0,
        ];
    }

    /** @return array{name: string, role: string, organization: string, can: array<string, bool>} */
    private function user(User $user): array
    {
        return [
            'name' => $user->name,
            'role' => $user->role->label(),
            'organization' => (string) Organization::query()->whereKey($user->organization_id)->value('name'),
            // Rechte nur für die Anzeige; geprüft wird immer auf dem Server
            'can' => collect(array_keys(Abilities::all()))->mapWithKeys(fn (string $ability): array => [$ability => $user->can($ability)])->all(),
        ];
    }
}
