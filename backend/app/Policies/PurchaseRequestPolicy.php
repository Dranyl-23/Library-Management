<?php

namespace App\Policies;

use App\Models\PurchaseRequest;
use App\Models\User;

class PurchaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isMember();
    }

    public function view(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->isStaff() || $purchaseRequest->requested_by_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('acquisitions.request');
    }

    public function review(User $user): bool
    {
        return $user->hasPermission('acquisitions.manage');
    }
}
