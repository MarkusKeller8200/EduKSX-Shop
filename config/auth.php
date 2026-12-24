<?php

use App\Models\User;

return [
    'defaults' => ['guard' => 'web', 'passwords' => null],

    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'accounts'],
    ],

    // Lokale Konten; der Treiber «accounts» (AppServiceProvider) sucht über alle Organisationen, weil der Mandant erst
    // aus dem Konto folgt. Entra ID und Ident kommen später als weitere Anbieter dazu (AN1, AN12).
    'providers' => [
        'accounts' => ['driver' => 'accounts', 'model' => User::class],
    ],
];
