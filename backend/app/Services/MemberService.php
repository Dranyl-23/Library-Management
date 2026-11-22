<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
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

                    $userUpdates['status'] = $statusVal === MembershipStatus::Active->value
                        ? UserStatus::Active
                        : ($statusVal === MembershipStatus::Suspended->value ? UserStatus::Suspended : UserStatus::Inactive);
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
}
