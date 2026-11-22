<?php

namespace App\Services;

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;

class ReportService
{
    /**
     * Generate role-scoped dashboard summary metrics from actual database records.
     *
     * @return array<string, mixed>
     */
    public function dashboardSummary(User $user): array
    {
        if ($user->isMember() && $user->member) {
            $member = $user->member;

            return [
                'role' => 'member',
                'active_borrowings_count' => $member->activeBorrowings()->count(),
                'overdue_borrowings_count' => $member->borrowings()->where('status', BorrowingStatus::Overdue)->count(),
                'total_borrowing_history_count' => $member->borrowings()->count(),
                'active_reservations_count' => $member->reservations()->active()->count(),
                'ready_for_pickup_count' => $member->reservations()->where('status', ReservationStatus::ReadyForPickup)->count(),
                'unpaid_fines_total' => number_format(
                    (float) $member->unpaidFines()->get()->sum(fn (Fine $f) => (float) $f->remainingBalance()),
                    2,
                    '.',
                    ''
                ),
            ];
        }

        return [
            'role' => $user->role?->slug ?? 'staff',
            'catalog' => [
                'total_titles' => Book::query()->active()->count(),
                'archived_titles' => Book::query()->whereNotNull('archived_at')->count(),
            ],
            'inventory' => [
                'total_copies' => BookCopy::count(),
                'available_copies' => BookCopy::where('status', CopyStatus::Available)->count(),
                'borrowed_copies' => BookCopy::where('status', CopyStatus::Borrowed)->count(),
                'reserved_hold_copies' => BookCopy::where('status', CopyStatus::ReservedHold)->count(),
                'maintenance_copies' => BookCopy::where('status', CopyStatus::Maintenance)->count(),
                'lost_copies' => BookCopy::where('status', CopyStatus::Lost)->count(),
            ],
            'members' => [
                'total_members' => Member::count(),
                'active_members' => Member::where('membership_status', MembershipStatus::Active)->count(),
            ],
            'circulation' => [
                'active_loans' => Borrowing::where('status', BorrowingStatus::Active)->count(),
                'overdue_loans' => Borrowing::where('status', BorrowingStatus::Overdue)->count(),
                'active_reservations' => Reservation::active()->count(),
            ],
            'finance' => [
                'outstanding_fines_amount' => number_format(
                    (float) Fine::whereIn('status', [FineStatus::Unpaid, FineStatus::PartiallyPaid])
                        ->get()
                        ->sum(fn (Fine $f) => (float) $f->remainingBalance()),
                    2,
                    '.',
                    ''
                ),
                'total_collected_payments' => number_format(
                    (float) Payment::where('status', PaymentStatus::Completed)->sum('amount'),
                    2,
                    '.',
                    ''
                ),
            ],
        ];
    }
}
