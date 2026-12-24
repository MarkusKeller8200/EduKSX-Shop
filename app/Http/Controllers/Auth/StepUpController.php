<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Frische Bestätigung mit dem Passkey vor heiklen Aktionen (Middleware eduksx.step-up). */
class StepUpController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('auth/bestaetigen');
    }

    public function options(Request $request): JsonResponse
    {
        return $this->json(Passkeys::stepUpOptions($request, $this->me()));
    }

    public function store(Request $request): JsonResponse
    {
        Passkeys::confirmStepUp($request, $this->me(), $this->credential($request));

        return $this->json(['redirect' => $request->session()->pull('url.intended', route('account'))]);
    }
}
