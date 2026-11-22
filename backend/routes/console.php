<?php

use App\Services\CirculationService;
use App\Services\ReservationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('library:process-circulation', function (
    CirculationService $circulationService,
    ReservationService $reservationService,
) {
    $overdueCount = $circulationService->markOverdueLoans();
    $expiredHoldsCount = $reservationService->expireOverdueHolds();

    $this->info("Marked {$overdueCount} overdue loans and expired {$expiredHoldsCount} reservation holds.");
})->purpose('Mark overdue loans and expire uncollected reservation holds');

Schedule::command('library:process-circulation')->hourly()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
