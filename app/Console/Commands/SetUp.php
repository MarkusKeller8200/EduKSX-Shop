<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Support\Organization as CurrentOrganization;
use Illuminate\Console\Command;

/** Grunddaten anlegen; wiederholbar und ändert Bestehendes nie. */
class SetUp extends Command
{
    protected $signature = 'shop:einrichten';

    protected $description = 'Schule der Instanz anlegen (wiederholbar)';

    public function handle(): int
    {
        $id = CurrentOrganization::instanceId();
        $organization = Organization::query()->find($id) ?? Organization::query()->create(['id' => $id, 'name' => (string) config('shop.organization_name')]);
        $this->components->twoColumnDetail('Schule', $organization->name);

        return self::SUCCESS;
    }
}
