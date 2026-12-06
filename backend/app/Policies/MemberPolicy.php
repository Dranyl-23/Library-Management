<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('members.view');
    }

    public function view(User $user, Member $member): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('members.view')
            || ($user->hasPermission('members.self') && $user->member?->id === $member->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('members.manage');
    }

    public function update(User $user, Member $member): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('members.manage')
            || ($user->hasPermission('members.self') && $user->member?->id === $member->id);
    }
}
