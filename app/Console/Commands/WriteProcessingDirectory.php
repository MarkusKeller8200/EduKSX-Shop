<?php

namespace App\Console\Commands;

use App\Data\ProcessingDirectory;
use Illuminate\Console\Command;

class WriteProcessingDirectory extends Command
{
    protected $signature = 'shop:datenschutz-verzeichnis';

    protected $description = 'Bearbeitungen in docs/DATENSCHUTZ-VERZEICHNIS.md aus dem Code nachführen';

    public function handle(): int
    {
        $path = base_path(ProcessingDirectory::PATH);
        file_put_contents($path, ProcessingDirectory::render((string) file_get_contents($path)));
        $this->components->info('Geschrieben: '.ProcessingDirectory::PATH);

        return self::SUCCESS;
    }
}
