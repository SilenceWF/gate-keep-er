<?php

use Illuminate\Support\Facades\Schedule;

// Reminds the admin on Monday mornings while the access review is due.
Schedule::command('review:remind')->weeklyOn(1, '08:40')->timezone('Europe/Athens')->withoutOverlapping();

// Tell the company Hub what waits for whom (does nothing until switched on in Admin → Settings).
Schedule::command('hub:sync')->hourly()->withoutOverlapping();

// Retention periods (docs/PRIVACY.md).
Schedule::command('privacy:prune')->dailyAt('01:45')->withoutOverlapping();

// Nightly Microsoft 365 directory sync (does nothing until switched on in Admin → Settings).
Schedule::command('entra:sync')->dailyAt('02:15')->withoutOverlapping();
