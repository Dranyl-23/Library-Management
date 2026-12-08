<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notifications\StaffOperationalAlertNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

class StaffAlertService
{
    public function notifyMemberReadyForApproval(User $applicant): void
    {
        $applicant->loadMissing('member');

        $recipients = $this->eligibleStaff('members.manage', excludeUserId: $applicant->id);
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            StaffOperationalAlertNotification::memberReadyForApproval($applicant, $applicant->member),
        );
    }

    public function notifyPurchaseRequestSubmitted(PurchaseRequest $purchaseRequest, User $requester): void
    {
        $recipients = $this->eligibleStaff('acquisitions.manage', excludeUserId: $requester->id);
        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            StaffOperationalAlertNotification::purchaseRequestSubmitted($purchaseRequest, $requester),
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function eligibleStaff(string $permissionSlug, ?int $excludeUserId = null): Collection
    {
        return User::query()
            ->with('role')
            ->active()
            ->whereNotNull('email_verified_at')
            ->when($excludeUserId !== null, fn (Builder $q) => $q->whereKeyNot($excludeUserId))
            ->whereHas('role', function (Builder $q) use ($permissionSlug): void {
                $q->where('slug', RoleSlug::Admin->value)
                    ->orWhere(function (Builder $staffQuery) use ($permissionSlug): void {
                        $staffQuery->where('slug', '!=', RoleSlug::Member->value)
                            ->whereHas('permissions', fn (Builder $pq) => $pq->where('slug', $permissionSlug));
                    });
            })
            ->get();
    }
}
