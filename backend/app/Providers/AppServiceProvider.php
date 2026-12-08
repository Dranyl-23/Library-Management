<?php

namespace App\Providers;

use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\Reservation;
use App\Policies\BorrowingPolicy;
use App\Policies\FinePolicy;
use App\Policies\MemberPolicy;
use App\Policies\PurchaseRequestPolicy;
use App\Policies\ReservationPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->environment('production'));
        Markdown::withSecuredEncoding();

        $this->configurePolicies();
        $this->configureRateLimiting();
    }

    private function configurePolicies(): void
    {
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(Borrowing::class, BorrowingPolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(Fine::class, FinePolicy::class);
        Gate::policy(PurchaseRequest::class, PurchaseRequestPolicy::class);
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();
            $perKeyLimit = (int) config('library.rate_limits.login', 5);

            $limits = [
                Limit::perMinute($perKeyLimit)->by('login|'.$email.'|'.$ip),
                Limit::perMinute(max($perKeyLimit * 4, 20))->by('login-ip|'.$ip),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(max($perKeyLimit * 2, 10))->by('login-email|'.$email);
            }

            return $limits;
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();
            $perKeyLimit = (int) config('library.rate_limits.password_reset', 3);

            $limits = [
                Limit::perMinute($perKeyLimit)->by('pwreset|'.$email.'|'.$ip),
                Limit::perMinute(max($perKeyLimit * 5, 15))->by('pwreset-ip|'.$ip),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(max($perKeyLimit * 2, 6))->by('pwreset-email|'.$email);
            }

            return $limits;
        });

        RateLimiter::for('password-reset-submit', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();

            $limits = [
                Limit::perMinute(5)->by('pwreset-submit|'.$email.'|'.$ip),
                Limit::perMinute(15)->by('pwreset-submit-ip|'.$ip),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(10)->by('pwreset-submit-email|'.$email);
            }

            return $limits;
        });

        RateLimiter::for('email-resend', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();

            $limits = [
                Limit::perMinute(3)->by('email-resend|'.$email.'|'.$ip),
                Limit::perMinute(15)->by('email-resend-ip|'.$ip),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(6)->by('email-resend-email|'.$email);
            }

            return $limits;
        });

        RateLimiter::for('staff-email', function (Request $request): Limit {
            return Limit::perMinute(10)->by('staff-email|'.($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('sensitive-auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by('sensitive-auth|'.($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('receipts', function (Request $request): Limit {
            return Limit::perMinute(15)->by('receipts|'.($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('email-verify', function (Request $request): Limit {
            return Limit::perMinute((int) config('library.rate_limits.email_verify', 10))->by((string) $request->ip());
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute((int) config('library.rate_limits.api', 60))->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('exports', function (Request $request): Limit {
            return Limit::perMinute((int) config('library.rate_limits.exports', 5))->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('public', function (Request $request): Limit {
            return Limit::perMinute((int) config('library.rate_limits.public', 120))->by($request->ip());
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute((int) config('library.rate_limits.register', 5))->by($request->ip());
        });
    }
}
