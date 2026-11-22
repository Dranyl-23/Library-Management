<?php

namespace App\Policies;

use App\Models\Fine;
use App\Models\User;

class FinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isMember();
    }

    public function view(User $user, Fine $fine): bool
    {
        return $user->isStaff() || ($user->isMember() && $fine->member_id === $user->member?->id);
    }

    public function assess(User $user): bool
    {
        return $user->isStaff();
    }

    public function recordPayment(User $user): bool
    {
        return $user->isStaff();
    }

    public function waive(User $user): bool
    {
        return $user->isAdmin();
    }

    public function voidPayment(User $user): bool
    {
        return $user->isAdmin();
    }
}
