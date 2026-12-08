<?php

namespace App\Console\Commands;

use App\Jobs\SyncUkrPoshtaJob;
use Illuminate\Console\Command;

class SyncUkrPoshta extends Command
{
    protected $signature = 'sync:ukr-poshta';

    protected $description = 'Sync Ukrposhta regions, cities, and post offices';

    public function handle(): int
    {
        SyncUkrPoshtaJob::dispatch()->onQueue('import');

        $this->info('Ukrposhta sync started');

        return self::SUCCESS;
    }
}
