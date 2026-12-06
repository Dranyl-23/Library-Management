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

            $user = User::create([
                'role_id' => $memberRole->id,
                'name' => $fullName,
                'email' => $data['email'],
                'status' => UserStatus::Active,
                'password' => $rawPassword,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $memberNumber = $data['member_number'] ?? sprintf('MBR-%s-%04d', now()->format('Y'), $user->id);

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
                'membership_status' => $data['membership_status'] ?? MembershipStatus::Active,
                'registered_at' => now(),
            ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'member.registered',
                subjectType: Member::class,
                subjectId: $member->id,
                after: $member->toArray(),
            );

            return $member->load('user');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMember(Member $member, array $data, ?User $actor = null): Member
    {
        return DB::transaction(function () use ($member, $data, $actor): Member {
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

            $member->loadMissing('user');

            if ($member->user) {
                $userUpdates = [];
                if (isset($data['first_name']) || isset($data['last_name'])) {
                    $userUpdates['name'] = $member->full_name;
                }
                if (isset($data['email'])) {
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
                'email' => $data['email'],
                'status' => UserStatus::Pending,
                'password' => (string) $data['password'],
            ]);

            $memberNumber = sprintf('MBR-%s-%04d', now()->format('Y'), $user->id);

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

            $user->notify(new VerifyEmailNotification);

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
}
