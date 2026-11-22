<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isMember();
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() || ($user->isMember() && $reservation->member_id === $user->member?->id);
    }

    public function create(User $user): bool
    {
        return $user->isStaff() || $user->isMember();
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() || ($user->isMember() && $reservation->member_id === $user->member?->id);
    }

    public function fulfill(User $user): bool
    {
        return $user->isStaff();
    }
}
