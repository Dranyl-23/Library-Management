<?php

namespace App\Policies;

use App\Models\Fine;
use App\Models\User;

class FinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['fines.view_all', 'fines.view_own']);
    }

    public function view(User $user, Fine $fine): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('fines.view_all')
            || ($user->hasPermission('fines.view_own') && $fine->member_id === $user->member?->id);
    }

    public function assess(User $user): bool
    {
        return $user->hasPermission('fines.assess');
    }

    public function recordPayment(User $user): bool
    {
        return $user->hasPermission('fines.collect_payment');
    }

    public function payOnline(User $user, Fine $fine): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('fines.collect_payment')
            || ($user->hasPermission('fines.view_own') && $fine->member_id === $user->member?->id);
    }

    public function waive(User $user): bool
    {
        return $user->hasPermission('fines.waive');
    }

    public function voidPayment(User $user): bool
    {
        return $user->hasPermission('fines.void_payment');
    }
}
