<?php

use App\Actions\RefreshLateFinesAction;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs the server cron entry: * * * * * php /path/to/artisan schedule:run
Artisan::command('fees:refresh-late-fines', function (RefreshLateFinesAction $action) {
    $this->info($action->execute() . ' bill(s) updated with late fines.');
})->purpose('Recalculate late fines on overdue unpaid fee bills');

Schedule::command('fees:refresh-late-fines')->dailyAt('00:30')->withoutOverlapping();
