<?php

namespace App\Console\Commands;

use App\Services\Privacy;
use Illuminate\Console\Command;

class PrivacyPrune extends Command
{
    protected $signature = 'privacy:prune';

    protected $description = 'Delete what is past its retention period and anonymise people who left';

    public function handle(Privacy $privacy): int
    {
        foreach ($privacy->prune() as $what => $count) {
            $this->line("$what: $count");
        }

        return self::SUCCESS;
    }
}
