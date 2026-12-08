<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function sendResetLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user && $user->status === UserStatus::Active) {
            $token = Password::broker()->createToken($user);
            $user->sendPasswordResetNotification($token);

            $this->auditLogService->record(
                actor: $user,
                action: 'auth.password_reset_requested',
                subjectType: User::class,
                subjectId: $user->id,
            );
        }

        // Always return a generic message to prevent email enumeration
        return response()->json([
            'message' => 'If an active account exists for that email address, a password reset link has been sent.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $targetUser = User::where('email', $email)->first();

        // Always verify token existence BEFORE revealing account status to prevent unauthenticated enumeration
        if (! $targetUser || ! Password::broker()->tokenExists($targetUser, $validated['token'])) {
            return response()->json([
                'message' => 'This password reset link is invalid or has expired.',
                'error_code' => 'INVALID_RESET_TOKEN',
                'errors' => [
                    'email' => ['This password reset link is invalid or has expired.'],
                ],
            ], 422);
        }

        if ($targetUser->status !== UserStatus::Active) {
            return response()->json([
                'message' => 'This account is inactive or suspended and cannot reset its password.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        $status = Password::broker()->reset(
            [
                'email' => $email,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all active Sanctum tokens across all devices
                $user->tokens()->delete();

                $this->auditLogService->record(
                    actor: $user,
                    action: 'auth.password_reset_completed',
                    subjectType: User::class,
                    subjectId: $user->id,
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'This password reset link is invalid or has expired.',
                'error_code' => 'INVALID_RESET_TOKEN',
                'errors' => [
                    'email' => ['This password reset link is invalid or has expired.'],
                ],
            ], 422);
        }

        return response()->json([
            'message' => 'Your password has been reset. You may now sign in with your new password.',
        ]);
    }
}
