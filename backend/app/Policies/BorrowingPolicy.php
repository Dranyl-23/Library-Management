<?php

namespace App\Policies;

use App\Models\Borrowing;
use App\Models\User;

class BorrowingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isMember();
    }

    public function view(User $user, Borrowing $borrowing): bool
    {
        return $user->isStaff() || ($user->isMember() && $borrowing->member_id === $user->member?->id);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function returnCopy(User $user): bool
    {
        return $user->isStaff();
    }

    public function renew(User $user, Borrowing $borrowing): bool
    {
        return $user->isStaff() || ($user->isMember() && $borrowing->member_id === $user->member?->id);
    }
}
