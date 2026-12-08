<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Notifications\MembershipApprovedNotification;
use App\Notifications\MembershipRejectedNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MemberService
{
    public function __construct(public AuditLogService $auditLogService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function registerMember(array $data, ?User $actor = null): Member
    {
        return DB::transaction(function () use ($data, $actor): Member {
            $memberRole = Role::firstOrCreate(
                ['slug' => RoleSlug::Member->value],
                ['name' => 'Member', 'description' => 'Self-service library member']
            );

            $fullName = trim("{$data['first_name']} {$data['last_name']}");
            $rawPassword = ! empty($data['password']) ? (string) $data['password'] : Str::password(16);

            $membershipStatus = $data['membership_status'] ?? MembershipStatus::Active;
            $statusVal = $membershipStatus instanceof MembershipStatus
                ? $membershipStatus->value
                : (string) $membershipStatus;

            $userStatus = match ($statusVal) {
                MembershipStatus::Active->value => UserStatus::Active,
                MembershipStatus::Pending->value => UserStatus::Pending,
                MembershipStatus::Suspended->value => UserStatus::Suspended,
                default => UserStatus::Inactive,
            };

            $user = User::create([
                'role_id' => $memberRole->id,
                'name' => $fullName,
                'email' => Str::lower(trim((string) $data['email'])),
                'status' => $userStatus,
                'password' => $rawPassword,
            ]);

            $memberNumber = $data['member_number'] ?? $this->generateUniqueMemberNumber($user->id);

            $member = Member::create([
                'user_id' => $user->id,
                'member_number' => $memberNumber,
                'student_id' => $data['student_id'] ?? null,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'contact_number' => $data['contact_number'],
                'address' => $data['address'],
                'course' => $data['course'] ?? null,
                'year_level' => $data['year_level'] ?? null,
                'membership_status' => $membershipStatus,
                'registered_at' => now(),
            ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'member.registered',
                subjectType: Member::class,
                subjectId: $member->id,
                after: $member->toArray(),
            );

            DB::afterCommit(static function () use ($user): void {
                $user->notify(new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED));
            });

            return $member->load('user');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMember(Member $member, array $data, ?User $actor = null): Member
    {
        return DB::transaction(function () use ($member, $data, $actor): Member {
            $member->loadMissing('user.role');

            // Prevent non-admin staff from mutating an Admin/Librarian user via a linked Member row
            if ($member->user && ! $member->user->isMember() && ($actor === null || ! $actor->isAdmin())) {
                throw new DomainException(
                    message: 'Only an administrator can modify a member profile linked to a staff account.',
                    errorCode: 'CROSS_ROLE_MUTATION_FORBIDDEN',
                    statusCode: 403,
                );
            }

            $isSelfService = $actor !== null && ! $actor->hasPermission('members.manage');
            $emailChanged = false;

            if (isset($data['email']) && $member->user) {
                $normalizedNewEmail = Str::lower(trim((string) $data['email']));
                $normalizedCurrentEmail = Str::lower(trim((string) $member->user->email));
                $data['email'] = $normalizedNewEmail;

                if ($normalizedNewEmail !== $normalizedCurrentEmail) {
                    if ($isSelfService) {
                        $currentPassword = (string) ($data['current_password'] ?? '');
                        if ($currentPassword === '' || ! Hash::check($currentPassword, $member->user->password)) {
                            throw new DomainException(
                                message: 'Please provide your current password to change your email address.',
                                errorCode: 'INVALID_CURRENT_PASSWORD',
                                statusCode: 422,
                            );
                        }
                    }
                    $emailChanged = true;
                }
            }

            if (isset($data['membership_status'])) {
                $targetStatus = $data['membership_status'] instanceof MembershipStatus
                    ? $data['membership_status']
                    : MembershipStatus::tryFrom((string) $data['membership_status']);

                if (
                    $member->membership_status === MembershipStatus::Pending
                    && $targetStatus !== null
                    && $targetStatus !== MembershipStatus::Pending
                ) {
                    throw new DomainException(
                        message: 'Pending member applications must be approved or rejected via the approval workflow.',
                        errorCode: 'USE_APPROVAL_WORKFLOW',
                        statusCode: 409,
                    );
                }
            }

            $before = $member->toArray();

            $memberFields = array_intersect_key($data, array_flip([
                'member_number',
                'student_id',
                'first_name',
                'last_name',
                'contact_number',
                'address',
                'course',
                'year_level',
                'membership_status',
            ]));

            $member->update($memberFields);

            if ($member->user) {
                $userUpdates = [];
                if (isset($data['first_name']) || isset($data['last_name'])) {
                    $userUpdates['name'] = $member->full_name;
                }
                if (isset($data['email']) && $data['email'] !== $member->user->email) {
                    $userUpdates['email'] = $data['email'];
                }
                if (isset($data['membership_status'])) {
                    $statusVal = $data['membership_status'] instanceof MembershipStatus
                        ? $data['membership_status']->value
                        : (string) $data['membership_status'];

                    $userUpdates['status'] = match ($statusVal) {
                        MembershipStatus::Active->value => UserStatus::Active,
                        MembershipStatus::Pending->value => UserStatus::Pending,
                        MembershipStatus::Suspended->value => UserStatus::Suspended,
                        default => UserStatus::Inactive,
                    };
                }

                if (! empty($userUpdates)) {
                    $member->user->update($userUpdates);

                    if ($emailChanged) {
                        $member->user->forceFill(['email_verified_at' => null])->save();
                        $member->user->tokens()->delete();

                        $targetUser = $member->user;
                        DB::afterCommit(static function () use ($targetUser): void {
                            $targetUser->notify(new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_EMAIL_CHANGE));
                        });
                    }

                    if (isset($userUpdates['status']) && $userUpdates['status'] !== UserStatus::Active) {
                        $member->user->tokens()->delete();
                    }
                }
            }

            $this->auditLogService->record(
                actor: $actor,
                action: 'member.updated',
                subjectType: Member::class,
                subjectId: $member->id,
                before: $before,
                after: $member->fresh()?->toArray(),
            );

            return $member->load('user');
        });
    }

    /**
     * Public self-registration creates a pending account awaiting email verification & staff approval.
     *
     * @param  array<string, mixed>  $data
     */
    public function selfRegisterMember(array $data): Member
    {
        return DB::transaction(function () use ($data): Member {
            $memberRole = Role::firstOrCreate(
                ['slug' => RoleSlug::Member->value],
                ['name' => 'Member', 'description' => 'Self-service library member']
            );

            $fullName = trim("{$data['first_name']} {$data['last_name']}");

            $user = User::create([
                'role_id' => $memberRole->id,
                'name' => $fullName,
                'email' => Str::lower(trim((string) $data['email'])),
                'status' => UserStatus::Pending,
                'password' => (string) $data['password'],
            ]);

            $memberNumber = $this->generateUniqueMemberNumber($user->id);

            $member = Member::create([
                'user_id' => $user->id,
                'member_number' => $memberNumber,
                'student_id' => $data['student_id'] ?? null,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'contact_number' => $data['contact_number'],
                'address' => $data['address'],
                'course' => $data['course'] ?? null,
                'year_level' => $data['year_level'] ?? null,
                'membership_status' => MembershipStatus::Pending,
                'registered_at' => now(),
            ]);

            $this->auditLogService->record(
                actor: $user,
                action: 'member.self_registered',
                subjectType: Member::class,
                subjectId: $member->id,
                after: $member->toArray(),
            );

            DB::afterCommit(static function () use ($user): void {
                $user->notify(new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_REGISTRATION));
            });

            return $member->load('user');
        });
    }

    public function approveMember(Member $member, User $staff): Member
    {
        return DB::transaction(function () use ($member, $staff): Member {
            $lockedMember = Member::with('user')->whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($lockedMember->membership_status !== MembershipStatus::Pending) {
                throw new DomainException(
                    message: 'Only pending membership applications can be approved.',
                    errorCode: 'MEMBER_NOT_PENDING',
                    statusCode: 409,
                );
            }

            if ($lockedMember->user && $lockedMember->user->email_verified_at === null) {
                throw new DomainException(
                    message: 'The applicant must verify their email address before membership approval.',
                    errorCode: 'EMAIL_NOT_VERIFIED',
                    statusCode: 409,
                );
            }

            $before = $lockedMember->toArray();

            $lockedMember->update([
                'membership_status' => MembershipStatus::Active,
            ]);

            if ($lockedMember->user) {
                $lockedMember->user->update([
                    'status' => UserStatus::Active,
                ]);
            }

            $this->auditLogService->record(
                actor: $staff,
                action: 'member.approved',
                subjectType: Member::class,
                subjectId: $lockedMember->id,
                before: $before,
                after: $lockedMember->fresh()?->toArray(),
            );

            $lockedMember->user?->notify(new MembershipApprovedNotification($lockedMember));

            return $lockedMember->load('user');
        });
    }

    public function rejectMember(Member $member, User $staff, ?string $reason = null): Member
    {
        return DB::transaction(function () use ($member, $staff, $reason): Member {
            $lockedMember = Member::with('user')->whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($lockedMember->membership_status !== MembershipStatus::Pending) {
                throw new DomainException(
                    message: 'Only pending membership applications can be rejected.',
                    errorCode: 'MEMBER_NOT_PENDING',
                    statusCode: 409,
                );
            }

            $before = $lockedMember->toArray();

            $lockedMember->update([
                'membership_status' => MembershipStatus::Rejected,
            ]);

            if ($lockedMember->user) {
                $lockedMember->user->update([
                    'status' => UserStatus::Inactive,
                ]);
                $lockedMember->user->tokens()->delete();
            }

            $this->auditLogService->record(
                actor: $staff,
                action: 'member.rejected',
                subjectType: Member::class,
                subjectId: $lockedMember->id,
                before: $before,
                after: array_merge($lockedMember->fresh()?->toArray() ?? [], ['rejection_reason' => $reason]),
            );

            $lockedMember->user?->notify(new MembershipRejectedNotification($lockedMember, $reason));

            return $lockedMember->load('user');
        });
    }

    /**
     * Consolidate a member's profile, active loans, recent history, reservations, and fines.
     *
     * @return array<string, mixed>
     */
    public function memberSummary(Member $member): array
    {
        $member->load(['user:id,email,status,email_verified_at'])
            ->loadCount(['activeBorrowings', 'borrowings', 'reservations', 'fines']);

        $activeBorrowings = $member->activeBorrowings()
            ->with(['copy.book', 'fines.payments'])
            ->latest('borrow_date')
            ->get();

        $recentBorrowings = $member->borrowings()
            ->with(['copy.book', 'returnRecord', 'fines.payments'])
            ->latest('borrow_date')
            ->limit(10)
            ->get();

        $reservations = $member->reservations()
            ->with(['book', 'fulfilledCopy'])
            ->latest('reservation_date')
            ->limit(15)
            ->get();

        $fines = $member->fines()
            ->with(['borrowing.copy.book', 'payments'])
            ->latest('assessed_at')
            ->limit(20)
            ->get();

        $unpaidCents = $member->unpaidFines()
            ->with('payments')
            ->get()
            ->sum(fn (Fine $f): int => (int) round(((float) $f->remainingBalance()) * 100));

        return [
            'member' => $member,
            'active_borrowings' => $activeBorrowings,
            'recent_borrowings' => $recentBorrowings,
            'reservations' => $reservations,
            'fines' => $fines,
            'unpaid_fines_total' => number_format($unpaidCents / 100, 2, '.', ''),
        ];
    }

    public function generateUniqueMemberNumber(int $userId): string
    {
        $year = now()->format('Y');
        $candidate = sprintf('MBR-%s-%04d', $year, $userId);

        if (! Member::where('member_number', $candidate)->exists()) {
            return $candidate;
        }

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $fallback = sprintf('MBR-%s-%04d-%s', $year, $userId, strtoupper(Str::random(4)));
            if (! Member::where('member_number', $fallback)->exists()) {
                return $fallback;
            }
        }

        return sprintf('MBR-%s-%s', $year, strtoupper(Str::ulid()->toBase32()));
    }
}
