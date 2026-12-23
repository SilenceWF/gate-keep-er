<?php

namespace App\Console\Commands;

use App\Services\HubLink;
use Illuminate\Console\Command;

class HubSync extends Command
{
    protected $signature = 'hub:sync';

    protected $description = 'Tell the company Hub what waits for whom';

    public function handle(HubLink $hub): int
    {
        if (! $hub->enabled()) {
            $this->line('Hub alerts are off.');

            return self::SUCCESS;
        }
        $result = $hub->sync();
        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }
        $this->info('Sent: '.json_encode($result['counts']));

        return self::SUCCESS;
    }
}
