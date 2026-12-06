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
        Model::preventLazyLoading(! $this->app->isProduction());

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
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute((int) config('library.rate_limits.login', 5))->by($key);
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute((int) config('library.rate_limits.password_reset', 3))->by($key);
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
