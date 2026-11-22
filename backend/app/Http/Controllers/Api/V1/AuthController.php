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

        if ($user->status !== UserStatus::Active) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_inactive',
                subjectType: User::class,
                subjectId: $user->id,
            );

            return response()->json([
                'message' => 'Your account is inactive or suspended. Please contact the library administrator.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($user->isMember() && $user->member && in_array($user->member->membership_status, [MembershipStatus::Inactive, MembershipStatus::Suspended], true)) {
            return response()->json([
                'message' => 'Your library membership is inactive or suspended.',
                'error_code' => 'MEMBERSHIP_INACTIVE',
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
