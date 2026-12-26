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

// A complete sample school for demos. Replaces the previous demo school
// (and only that one - real institutes are never touched).
Artisan::command('demo:school', function (App\Actions\CreateDemoInstituteAction $action) {
    $this->info('Building the demo school... (about a minute)');
    $result = $action->execute();
    $this->info('Done: '.$result['institute']->name);
    $this->table(['Role', 'Name', 'Login ID'], collect($result['logins'])->map(fn ($u, $role) => [$role, $u['name'], $u['login']])->values());
    $this->line('Password for every demo login: '.App\Actions\CreateDemoInstituteAction::PASSWORD);
})->purpose('Create (or reset) the demo school with sample data');
