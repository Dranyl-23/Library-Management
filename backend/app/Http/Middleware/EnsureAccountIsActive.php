<?php

namespace App\Http\Middleware;

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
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
            $user->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Your user account is inactive or suspended.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($user->isMember() && $user->member && in_array($user->member->membership_status, [MembershipStatus::Inactive, MembershipStatus::Suspended], true)) {
            return response()->json([
                'message' => 'Your library membership is currently inactive or suspended.',
                'error_code' => 'MEMBERSHIP_INACTIVE',
            ], 403);
        }

        return $next($request);
    }
}
