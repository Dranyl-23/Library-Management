<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Static bcrypt hash used for constant-time verification when an account does not exist.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(public AuditLogService $auditLogService) {}

    public function login(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = strtolower(trim($validated['email']));

        $user = User::with(['role.permissions', 'member'])
            ->where('email', $email)
            ->first();

        $passwordMatches = Hash::check(
            $validated['password'],
            $user !== null ? $user->password : self::DUMMY_PASSWORD_HASH
        );

        if (! $user || ! $passwordMatches) {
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

        if ($user->email_verified_at === null) {
            $this->auditLogService->record(
                actor: $user,
                action: 'auth.login_blocked_unverified',
                subjectType: User::class,
                subjectId: $user->id,
            );

            return response()->json([
                'message' => 'Please verify your email address before signing in. Check your inbox or request a fresh verification link below.',
                'error_code' => 'EMAIL_UNVERIFIED',
            ], 403);
        }

        if ($user->isMember() && $user->member && $user->member->membership_status !== MembershipStatus::Active) {
            $errorCode = match ($user->member->membership_status) {
                MembershipStatus::Pending => 'ACCOUNT_PENDING_APPROVAL',
                MembershipStatus::Rejected => 'MEMBERSHIP_REJECTED',
                MembershipStatus::Expired => 'MEMBERSHIP_EXPIRED',
                default => 'MEMBERSHIP_INACTIVE',
            };

            $message = match ($errorCode) {
                'ACCOUNT_PENDING_APPROVAL' => 'Your library membership is pending librarian approval.',
                'MEMBERSHIP_EXPIRED' => 'Your library membership has expired. Please contact the circulation desk to renew.',
                default => 'Your library membership is inactive, rejected, or suspended.',
            };

            return response()->json([
                'message' => $message,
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
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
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

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => ['nullable', 'string', 'max:255'],
        ]);

        $newName = trim($validated['name']);
        $newEmail = strtolower(trim($validated['email']));
        $emailChanged = $newEmail !== strtolower(trim((string) $user->email));

        if ($emailChanged) {
            if (empty($validated['current_password']) || ! Hash::check((string) $validated['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'Your current password is required to change your email address.',
                    'error_code' => 'INVALID_CURRENT_PASSWORD',
                    'errors' => [
                        'current_password' => ['The current password is incorrect.'],
                    ],
                ], 422);
            }
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        DB::transaction(function () use ($user, $newName, $newEmail, $emailChanged, $before): void {
            $user->name = $newName;
            $user->email = $newEmail;

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($emailChanged) {
                $user->tokens()->delete();
                DB::afterCommit(static function () use ($user): void {
                    $user->notify(new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_EMAIL_CHANGE));
                });
            }

            $this->auditLogService->record(
                actor: $user,
                action: 'auth.profile_updated',
                subjectType: User::class,
                subjectId: $user->id,
                before: $before,
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_changed' => $emailChanged,
                ],
            );
        });

        $user->refresh()->load(['role.permissions', 'member']);

        return response()->json([
            'message' => $emailChanged
                ? 'Email updated. Please verify your new email address before signing back in.'
                : 'Account profile updated successfully.',
            'email_changed' => $emailChanged,
            'data' => new UserResource($user),
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->getKey() : null;

        $tokens = $user->tokens()
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PersonalAccessToken $token) => [
                'id' => $token->id,
                'name' => $token->name,
                'is_current' => $currentTokenId !== null && $token->id === $currentTokenId,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['data' => $tokens]);
    }

    public function revokeSession(Request $request, int $tokenId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->getKey() : null;

        /** @var PersonalAccessToken|null $target */
        $target = $user->tokens()->whereKey($tokenId)->first();

        if (! $target) {
            return response()->json([
                'message' => 'Session not found.',
                'error_code' => 'SESSION_NOT_FOUND',
            ], 404);
        }

        if ($currentTokenId !== null && $target->id === $currentTokenId) {
            return response()->json([
                'message' => 'You cannot revoke your active current session here. Use Sign Out instead.',
                'error_code' => 'CURRENT_SESSION_PROTECTED',
            ], 422);
        }

        $tokenName = $target->name;
        $target->delete();

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.session_revoked',
            subjectType: User::class,
            subjectId: $user->id,
            after: ['revoked_token_id' => $tokenId, 'device_name' => $tokenName],
        );

        return response()->json([
            'message' => 'Session revoked successfully.',
        ]);
    }

    public function revokeOtherSessions(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentToken = $user->currentAccessToken();

        $query = $user->tokens();
        if ($currentToken instanceof PersonalAccessToken) {
            $query->whereKeyNot($currentToken->getKey());
        }

        $revokedCount = $query->delete();

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.sessions_revoked',
            subjectType: User::class,
            subjectId: $user->id,
            after: ['revoked_count' => $revokedCount],
        );

        return response()->json([
            'message' => $revokedCount > 0
                ? "Signed out of {$revokedCount} other active ".($revokedCount === 1 ? 'session.' : 'sessions.')
                : 'No other active sessions were found.',
            'data' => ['revoked_count' => $revokedCount],
        ]);
    }

    public function securityActivity(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $securityActions = [
            'auth.login',
            'auth.login_failed',
            'auth.logout',
            'auth.password_updated',
            'auth.password_reset_requested',
            'auth.password_reset_completed',
            'auth.email_verified',
            'auth.verification_resent',
            'auth.profile_updated',
            'auth.session_revoked',
            'auth.sessions_revoked',
        ];

        $logs = AuditLog::query()
            ->where(function ($query) use ($user): void {
                $query->where('actor_user_id', $user->id)
                    ->orWhere(function ($sub) use ($user): void {
                        $sub->where('subject_type', User::class)
                            ->where('subject_id', $user->id);
                    });
            })
            ->whereIn('action', $securityActions)
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $logs]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'email_due_soon' => ['sometimes', 'boolean'],
            'email_reservations' => ['sometimes', 'boolean'],
            'email_purchase_requests' => ['sometimes', 'boolean'],
            'email_staff_alerts' => ['sometimes', 'boolean'],
            'desk_table_density' => ['sometimes', 'string', Rule::in(['comfortable', 'compact'])],
            'desk_auto_focus_scanner' => ['sometimes', 'boolean'],
            'desk_auto_print_receipt' => ['sometimes', 'boolean'],
        ]);

        $merged = array_merge($user->resolvedPreferences(), $validated);
        $user->preferences = $merged;
        $user->save();

        $this->auditLogService->record(
            actor: $user,
            action: 'auth.preferences_updated',
            subjectType: User::class,
            subjectId: $user->id,
            after: $merged,
        );

        $user->load(['role.permissions', 'member']);

        return response()->json([
            'message' => 'Preferences saved.',
            'data' => new UserResource($user),
        ]);
    }
}
