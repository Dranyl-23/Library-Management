<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Member $member): bool
    {
        return $user->isStaff() || ($user->isMember() && $user->member?->id === $member->id);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Member $member): bool
    {
        return $user->isStaff() || ($user->isMember() && $user->member?->id === $member->id);
    }
}
