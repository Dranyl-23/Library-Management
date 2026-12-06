<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['reservations.view_all', 'reservations.self']);
    }

    public function view(User $user, Reservation $reservation): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('reservations.view_all')
            || ($user->hasPermission('reservations.self') && $reservation->member_id === $user->member?->id);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['reservations.manage', 'reservations.self']);
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        $user->loadMissing('member');

        return $user->hasPermission('reservations.manage')
            || ($user->hasPermission('reservations.self') && $reservation->member_id === $user->member?->id);
    }

    public function fulfill(User $user): bool
    {
        return $user->hasPermission('reservations.manage');
    }
}
