<?php

namespace App\Console\Commands;

use App\Notifications\ReviewDue;
use App\Services\Notifier;
use App\Services\Reviews;
use Illuminate\Console\Command;

class ReviewRemind extends Command
{
    protected $signature = 'review:remind';

    protected $description = 'Remind the admin when the access review is due';

    public function handle(Reviews $reviews, Notifier $notify): int
    {
        if ($reviews->isDue()) {
            $notify->admins(new ReviewDue);
            $this->info('Reminder sent.');
        }

        return self::SUCCESS;
    }
}
