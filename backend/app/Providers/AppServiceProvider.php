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

            return [
                Limit::perMinute($perKeyLimit)->by($email.'|'.$ip),
                Limit::perMinute(max($perKeyLimit * 4, 20))->by('login-ip|'.$ip),
                Limit::perMinute(max($perKeyLimit * 2, 10))->by('login-email|'.$email),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();
            $perKeyLimit = (int) config('library.rate_limits.password_reset', 3);

            return [
                Limit::perMinute($perKeyLimit)->by($email.'|'.$ip),
                Limit::perMinute(max($perKeyLimit * 5, 15))->by('pwreset-ip|'.$ip),
                Limit::perMinute(max($perKeyLimit * 2, 6))->by('pwreset-email|'.$email),
            ];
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
