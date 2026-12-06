<?php

namespace App\Http\Middleware;

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'error_code' => 'UNAUTHENTICATED',
            ], 401);
        }

        if ($user->status !== UserStatus::Active) {
            $token = $user->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return response()->json([
                'message' => 'Your user account is inactive or suspended.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($user->email_verified_at === null) {
            $token = $user->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return response()->json([
                'message' => 'Please verify your email address before accessing your account. Check your inbox for your verification link.',
                'error_code' => 'EMAIL_UNVERIFIED',
            ], 403);
        }

        $user->loadMissing(['role.permissions', 'member']);

        if ($user->isMember() && $user->member && $user->member->membership_status !== MembershipStatus::Active) {
            $token = $user->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            $isExpired = $user->member->membership_status === MembershipStatus::Expired;

            return response()->json([
                'message' => $isExpired
                    ? 'Your library membership has expired. Please contact the circulation desk to renew.'
                    : 'Your library membership is currently inactive, pending, or suspended.',
                'error_code' => $isExpired ? 'MEMBERSHIP_EXPIRED' : 'MEMBERSHIP_INACTIVE',
            ], 403);
        }

        return $next($request);
    }
}
