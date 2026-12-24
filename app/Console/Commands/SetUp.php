<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\VatRate;
use App\Support\Organization as CurrentOrganization;
use Illuminate\Console\Command;

/** Grunddaten anlegen; wiederholbar und ändert Bestehendes nie. */
class SetUp extends Command
{
    protected $signature = 'shop:einrichten';

    protected $description = 'Schule der Instanz und MWST-Sätze anlegen (wiederholbar)';

    /** Schweizer Sätze seit 1.1.2024 (ESTV) als Grunddaten; danach pflegt sie der Einkauf. */
    private const array VAT_RATES = ['standard' => 810, 'reduced' => 260];

    public function handle(): int
    {
        $id = CurrentOrganization::instanceId();
        $organization = Organization::query()->find($id) ?? Organization::query()->create(['id' => $id, 'name' => (string) config('shop.organization_name')]);
        $this->components->twoColumnDetail('Schule', $organization->name);

        if (! VatRate::query()->exists()) {
            foreach (self::VAT_RATES as $code => $basisPoints) {
                VatRate::query()->create(['code' => $code, 'rate_basis_points' => $basisPoints, 'valid_from' => '2024-01-01']);
            }
            $this->components->twoColumnDetail('MWST-Sätze', 'angelegt, bitte unter Einkauf › MWST-Sätze prüfen');
        }

        return self::SUCCESS;
    }
}
