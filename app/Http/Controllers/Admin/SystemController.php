<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Orders\OrderItemsController;
use App\Support\AppVersion;
use App\Support\Decimal;
use App\Support\InstanceSettings;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Module;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Steckbrief der Instanz und Angaben für das Impressum; nie Rohprotokolle (KONZEPT-MODULVORLAGE MV3). */
class SystemController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('admin/system', [
            'version' => AppVersion::current(),
            'core' => Module::coreVersion(),
            'php' => PHP_VERSION,
            'openJobs' => DB::table('jobs')->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
            'imprint' => InstanceSettings::imprint(),
            'labels' => InstanceSettings::IMPRINT,
            'approvalLimit' => Decimal::fromHundredths(InstanceSettings::approvalLimit()),
            'maxLength' => InstanceSettings::MAX_LENGTH,
        ]);
    }

    public function updateImprint(Request $request, Settings $settings): RedirectResponse
    {
        $data = $request->validate(array_fill_keys(array_keys(InstanceSettings::IMPRINT), ['present', 'nullable', 'string', 'max:'.InstanceSettings::MAX_LENGTH]), [], InstanceSettings::IMPRINT);
        $values = [];
        foreach ($data as $field => $value) {
            $values["imprint.{$field}"] = (string) $value;
        }
        $settings->set($values, $this->me()->id);

        return redirect()->route('admin.system')->with('status', 'Impressum gespeichert.');
    }

    /** Die Grenze bestimmt, wann es zwei Personen braucht; jede Änderung steht im Sicherheitsprotokoll. */
    public function updateApprovalLimit(Request $request): RedirectResponse
    {
        $text = $request->validate(['approval_limit' => ['bail', 'required', 'string', OrderItemsController::price()]], [], ['approval_limit' => 'Zweite Freigabe ab'])['approval_limit'];
        [$old, $new] = [InstanceSettings::approvalLimit(), (int) Decimal::toHundredths($text)];
        InstanceSettings::setApprovalLimit($new, $this->me()->id);
        LocalLogin::log('order.approval_limit_changed', $this->me()->organization_id, new Actor('user', $this->me()->id), ['old_cents' => $old, 'new_cents' => $new]);

        return redirect()->route('admin.system')->with('status', 'Grenze gespeichert.');
    }
}
