<?php

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\ReservationService;
use Database\Seeders\CoreSetupSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('library:create-admin {--name= : Full name of the administrator} {--email= : Administrator email address} {--password= : Administrator password (min 8 chars)}', function () {
    Artisan::call('db:seed', ['--class' => CoreSetupSeeder::class, '--force' => true]);

    $name = trim((string) ($this->option('name') ?: $this->ask('Administrator full name')));
    $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email address'))));
    $password = (string) ($this->option('password') ?: $this->secret('Administrator password (min 8 characters)'));

    $validator = Validator::make(
        ['name' => $name, 'email' => $email, 'password' => $password],
        [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $adminRole = Role::where('slug', RoleSlug::Admin->value)->firstOrFail();

    $user = User::create([
        'role_id' => $adminRole->id,
        'name' => $name,
        'email' => $email,
        'status' => UserStatus::Active,
        'password' => Hash::make($password),
    ]);
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->info("Administrator account created successfully: {$user->name} <{$user->email}>");

    return 0;
})->purpose('Seed core roles/settings and create an Administrator account');

Artisan::command('library:process-circulation', function (
    CirculationService $circulationService,
    ReservationService $reservationService,
) {
    $steps = [
        'mark_overdue_loans' => fn (): int => $circulationService->markOverdueLoans(),
        'send_due_soon_reminders' => fn (): int => $circulationService->sendDueSoonReminders(),
        'expire_overdue_holds' => fn (): int => $reservationService->expireOverdueHolds(),
        'send_hold_expiring_reminders' => fn (): int => $reservationService->sendHoldExpiringReminders(),
    ];

    $counts = [];
    $hadErrors = false;

    foreach ($steps as $stepName => $runner) {
        try {
            $counts[$stepName] = $runner();
        } catch (Throwable $e) {
            $hadErrors = true;
            $counts[$stepName] = 0;
            Log::error("Circulation scheduled task step [{$stepName}] failed.", [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            $this->error("Step [{$stepName}] failed: {$e->getMessage()}");
        }
    }

    $this->info(sprintf(
        'Marked %d overdue loans, sent %d due-soon reminders, expired %d reservation holds, and sent %d hold-expiring alerts.',
        $counts['mark_overdue_loans'],
        $counts['send_due_soon_reminders'],
        $counts['expire_overdue_holds'],
        $counts['send_hold_expiring_reminders'],
    ));

    return $hadErrors ? 1 : 0;
})->purpose('Mark overdue loans, expire reservation holds, and send proactive reminders');

Schedule::command('library:process-circulation')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('sanctum:prune-expired --hours=24')->daily()->onOneServer();
Schedule::command('queue:prune-failed --hours=168')->daily()->onOneServer();
Schedule::command('auth:clear-resets')->daily()->onOneServer();
