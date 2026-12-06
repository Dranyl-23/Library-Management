<?php

namespace App\Policies;

use App\Models\Borrowing;
use App\Models\User;

class BorrowingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['circulation.view_all', 'circulation.view_own']);
    }

    public function view(User $user, Borrowing $borrowing): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('circulation.view_all')
            || ($user->hasPermission('circulation.view_own') && $borrowing->member_id === $user->member?->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('circulation.checkout');
    }

    public function returnCopy(User $user): bool
    {
        return $user->hasPermission('circulation.return');
    }

    public function renew(User $user, Borrowing $borrowing): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('circulation.renew')
            && ($user->hasPermission('circulation.view_all') || $borrowing->member_id === $user->member?->id);
    }
}
