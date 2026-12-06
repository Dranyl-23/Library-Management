<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::with(['role.permissions', 'member'])
            ->where('email', $validated['email'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_failed',
                subjectType: User::class,
                subjectId: $user?->id,
                after: ['email' => $validated['email']],
            );

            return response()->json([
                'message' => 'The provided credentials are incorrect.',
                'error_code' => 'INVALID_CREDENTIALS',
            ], 401);
        }

        if ($user->status === UserStatus::Pending) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_pending',
                subjectType: User::class,
                subjectId: $user->id,
            );

            if ($user->email_verified_at === null) {
                return response()->json([
                    'message' => 'Please verify your email address first. After verification, a librarian will approve your account.',
                    'error_code' => 'EMAIL_UNVERIFIED',
                ], 403);
            }

            return response()->json([
                'message' => 'Your email is verified, and your library membership is pending librarian approval.',
                'error_code' => 'ACCOUNT_PENDING_APPROVAL',
            ], 403);
        }

        if ($user->status !== UserStatus::Active) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_inactive',
                subjectType: User::class,
                subjectId: $user->id,
            );

            if ($user->isMember() && $user->member?->membership_status === MembershipStatus::Rejected) {
                return response()->json([
                    'message' => 'Your library membership application was declined. Please contact the circulation desk.',
                    'error_code' => 'MEMBERSHIP_REJECTED',
                ], 403);
            }

            return response()->json([
                'message' => 'Your account is inactive or suspended. Please contact the library administrator.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($user->isMember() && $user->member && in_array($user->member->membership_status, [MembershipStatus::Pending, MembershipStatus::Inactive, MembershipStatus::Suspended, MembershipStatus::Rejected], true)) {
            $errorCode = match ($user->member->membership_status) {
                MembershipStatus::Pending => 'ACCOUNT_PENDING_APPROVAL',
                MembershipStatus::Rejected => 'MEMBERSHIP_REJECTED',
                default => 'MEMBERSHIP_INACTIVE',
            };

            return response()->json([
                'message' => $errorCode === 'ACCOUNT_PENDING_APPROVAL'
                    ? 'Your library membership is pending librarian approval.'
                    : 'Your library membership is inactive, rejected, or suspended.',
                'error_code' => $errorCode,
            ], 403);
        }

        $expirationMinutes = config('sanctum.expiration');
        $expiresAt = is_numeric($expirationMinutes) ? now()->addMinutes((int) $expirationMinutes) : null;

        $tokenResult = $user->createToken(
            name: $validated['device_name'] ?? 'vue-spa',
            abilities: ['*'],
            expiresAt: $expiresAt,
        );

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.login',
            subjectType: User::class,
            subjectId: $user->id,
        );

        return response()->json([
            'message' => 'Authenticated successfully.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $tokenResult->plainTextToken,
                'expires_at' => $expiresAt?->toIso8601String(),
            ],
        ]);
    }

    public function me(Request $request): UserResource
    {
        $user = $request->user()->load(['role.permissions', 'member']);

        return new UserResource($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken instanceof PersonalAccessToken) {
                $currentToken->delete();
            } else {
                $user->tokens()->delete();
            }

            $this->auditLogService->record(
                actor: $user,
                action: 'auth.logout',
                subjectType: User::class,
                subjectId: $user->id,
            );
        }

        return response()->json(null, 204);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'The current password is incorrect.',
                'error_code' => 'INVALID_CURRENT_PASSWORD',
                'errors' => [
                    'current_password' => ['The current password is incorrect.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        // Revoke all other active sessions/tokens after a password change
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
        }

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.password_updated',
            subjectType: User::class,
            subjectId: $user->id,
        );

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }
}
