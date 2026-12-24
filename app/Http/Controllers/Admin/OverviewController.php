<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\InstanceSettings;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Übersicht der Administration: nur Zahlen, keine Namen (KONZEPT-MODULVORLAGE MV2). */
class OverviewController extends Controller
{
    public function __invoke(): Response
    {
        $active = User::query()->whereNull('disabled_at')->pluck('id');
        $ready = DB::table(Passkeys::TABLE)->whereIn('account_id', $active)->distinct()->count('account_id');

        return Inertia::render('admin/uebersicht', [
            'counts' => [
                'active' => $active->count(),
                'locked' => User::query()->whereNotNull('disabled_at')->count(),
                'without_passkey' => $active->count() - $ready,
            ],
            'hasImprint' => InstanceSettings::imprint()['operator'] !== '',
        ]);
    }
}
