<?php

namespace App\Http\Middleware;

use App\Support\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = CurrentUser::get();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Rechte nur für die Anzeige; geprüft wird immer auf dem Server
            'user' => $user === null ? null : ['name' => $user->name, 'can' => ['accounts' => $user->can('accounts.read')]],
            'status' => fn () => $request->hasSession() ? $request->session()->get('status') : null,
        ];
    }
}
