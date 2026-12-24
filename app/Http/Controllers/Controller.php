<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CurrentUser;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function me(): User
    {
        return CurrentUser::require();
    }

    /** Antwort mit Personendaten oder Geheimnissen: nie zwischenspeichern. */
    protected function json(mixed $data): JsonResponse
    {
        return new JsonResponse($data, 200, ETag::privateHeaders(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Antwort des Geräts, unverändert als JSON für Auth\Passkeys. */
    protected function credential(Request $request): string
    {
        $request->validate(['credential' => ['required', 'array']]);

        return json_encode($request->input('credential'), JSON_THROW_ON_ERROR);
    }
}
