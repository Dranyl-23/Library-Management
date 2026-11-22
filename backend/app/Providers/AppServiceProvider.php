<?php

namespace App\Providers;

use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\PersonalAccessToken;
use App\Models\Reservation;
use App\Models\User;
use App\Policies\BorrowingPolicy;
use App\Policies\FinePolicy;
use App\Policies\MemberPolicy;
use App\Policies\ReservationPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $this->configureAuthenticationGuard();
        $this->configurePolicies();
        $this->configureRateLimiting();
    }

    private function configureAuthenticationGuard(): void
    {
        Auth::viaRequest('sanctum', function (Request $request): ?User {
            $sessionUser = Auth::guard('web')->user();
            if ($sessionUser instanceof User) {
                return $sessionUser;
            }

            $bearer = $request->bearerToken();
            if (! $bearer) {
                return null;
            }

            $accessToken = PersonalAccessToken::findToken($bearer);
            if (! $accessToken) {
                return null;
            }

            if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
                return null;
            }

            $user = $accessToken->tokenable;
            if (! $user instanceof User) {
                return null;
            }

            $accessToken->forceFill(['last_used_at' => now()])->saveQuietly();

            return $user->withAccessToken($accessToken);
        });
    }

    private function configurePolicies(): void
    {
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(Borrowing::class, BorrowingPolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(Fine::class, FinePolicy::class);
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('exports', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });
    }
}
