<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Filet de sécurité du minuteur de tour (les jobs ExpireTurn font le travail normal).
Illuminate\Support\Facades\Schedule::command('games:expire-turns')->everyMinute()->withoutOverlapping();
