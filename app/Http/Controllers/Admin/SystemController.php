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
            'limits' => $this->limits(),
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

    /** Die Grenzen bestimmen, wann es zwei Personen oder eine neue Freigabe braucht; jede Änderung steht im Protokoll. */
    public function updateLimits(Request $request): RedirectResponse
    {
        $labels = array_map(fn (array $limit): string => $limit[0], InstanceSettings::LIMITS);
        $data = $request->validate([
            ...array_fill_keys(array_keys($labels), ['bail', 'required', 'string', OrderItemsController::price()]),
            'price_rise_percent' => ['bail', 'required', 'integer', 'between:0,100'],
        ], [], $labels);
        $new = [];
        foreach ($data as $field => $value) {
            $new[$field] = $field === 'price_rise_percent' ? (int) $value : (int) Decimal::toHundredths((string) $value);
        }
        $old = [];
        foreach (array_keys(InstanceSettings::LIMITS) as $field) {
            $old[$field] = InstanceSettings::limit($field);
        }
        InstanceSettings::setLimits($new, $this->me()->id);
        foreach (array_keys(array_diff_assoc($new, $old)) as $field) {
            LocalLogin::log('order.limit_changed', $this->me()->organization_id, new Actor('user', $this->me()->id), ['limit' => $field, 'old' => $old[$field], 'new' => $new[$field]]);
        }

        return redirect()->route('admin.system')->with('status', 'Grenzen gespeichert.');
    }

    /** @return array<string, string> */
    private function limits(): array
    {
        $fields = array_keys(InstanceSettings::LIMITS);

        return array_combine($fields, array_map(fn (string $field): string => $field === 'price_rise_percent' ? (string) InstanceSettings::limit($field) : Decimal::fromHundredths(InstanceSettings::limit($field)), $fields));
    }
}
