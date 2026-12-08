<?php

namespace App\Services;

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\ReturnRecord;
use App\Models\User;
use App\Notifications\DueSoonReminderNotification;
use App\Notifications\OverdueLoanReminderNotification;
use App\Notifications\ReservationReadyForPickupNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CirculationService
{
    public function __construct(
        public PolicyService $policyService,
        public AuditLogService $auditLogService,
    ) {}

    public function checkout(Member $member, BookCopy $copy, User $staff, ?string $customDueDate = null): Borrowing
    {
        return DB::transaction(function () use ($member, $copy, $staff, $customDueDate): Borrowing {
            // 1. Canonical lock order: Book -> BookCopy -> Member -> Borrowing -> Reservation
            $lockedBook = Book::whereKey($copy->book_id)->lockForUpdate()->firstOrFail();
            $lockedCopy = BookCopy::whereKey($copy->id)->lockForUpdate()->firstOrFail();
            $lockedMember = Member::with('user')->whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($lockedBook->archived_at !== null) {
                throw new DomainException(
                    message: 'Cannot check out a copy belonging to an archived book title.',
                    errorCode: 'BOOK_ARCHIVED',
                    statusCode: 409,
                );
            }

            // 2. Validate member account & membership status
            if (! $lockedMember->isActive() || ($lockedMember->user && ! $lockedMember->user->isActive())) {
                throw new DomainException(
                    message: 'Member account is not active and cannot borrow books.',
                    errorCode: 'MEMBER_INACTIVE',
                    statusCode: 409,
                );
            }

            // 3. Validate member unpaid fine threshold using exact decimal arithmetic
            $this->assertWithinUnpaidFineThreshold($lockedMember);

            // 4. Validate active borrowings limit
            $activeLoansCount = $lockedMember->activeBorrowings()->count();
            $maxLoans = $this->policyService->maxActiveLoans();

            if ($activeLoansCount >= $maxLoans) {
                throw new DomainException(
                    message: "Member has reached the maximum active borrowing limit ({$maxLoans}).",
                    errorCode: 'BORROW_LIMIT_EXCEEDED',
                    statusCode: 409,
                );
            }

            // 5. Validate copy availability & reservation holds
            $matchingReservation = null;

            if ($lockedCopy->status === CopyStatus::ReservedHold) {
                $matchingReservation = Reservation::query()
                    ->where('book_id', $lockedCopy->book_id)
                    ->where('fulfilled_copy_id', $lockedCopy->id)
                    ->where('status', ReservationStatus::ReadyForPickup)
                    ->lockForUpdate()
                    ->first();

                if (! $matchingReservation || $matchingReservation->member_id !== $lockedMember->id) {
                    throw new DomainException(
                        message: 'This physical copy is currently held on reservation for another member.',
                        errorCode: 'COPY_RESERVED_FOR_ANOTHER_MEMBER',
                        statusCode: 409,
                    );
                }

                if ($matchingReservation->expires_at !== null && $matchingReservation->expires_at->isPast()) {
                    throw new DomainException(
                        message: 'This reservation pickup hold has expired.',
                        errorCode: 'RESERVATION_HOLD_EXPIRED',
                        statusCode: 409,
                    );
                }
            } elseif ($lockedCopy->status !== CopyStatus::Available) {
                throw new DomainException(
                    message: "Physical copy [{$lockedCopy->accession_number}] is not available for checkout (current status: {$lockedCopy->status->value}).",
                    errorCode: 'COPY_UNAVAILABLE',
                    statusCode: 409,
                );
            } else {
                // Copy is Available; check if member has a pending reservation on this title
                $matchingReservation = Reservation::query()
                    ->where('book_id', $lockedCopy->book_id)
                    ->where('member_id', $lockedMember->id)
                    ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::ReadyForPickup])
                    ->lockForUpdate()
                    ->first();
            }

            if ($lockedCopy->activeBorrowing()->exists()) {
                throw new DomainException(
                    message: 'Physical copy already has an active borrowing record.',
                    errorCode: 'COPY_ALREADY_BORROWED',
                    statusCode: 409,
                );
            }

            $borrowDate = now();
            $dueDate = $customDueDate
                ? Carbon::parse($customDueDate)
                : (clone $borrowDate)->addDays($this->policyService->loanDurationDays());

            $borrowing = Borrowing::create([
                'member_id' => $lockedMember->id,
                'copy_id' => $lockedCopy->id,
                'borrowed_by' => $staff->id,
                'borrow_date' => $borrowDate,
                'due_date' => $dueDate,
                'status' => BorrowingStatus::Active,
                'renewed_count' => 0,
            ]);

            $lockedCopy->update(['status' => CopyStatus::Borrowed]);

            if ($matchingReservation) {
                $previouslyHeldCopyId = $matchingReservation->fulfilled_copy_id;
                $wasPending = $matchingReservation->status === ReservationStatus::Pending;

                $matchingReservation->update([
                    'status' => ReservationStatus::Fulfilled,
                    'fulfilled_copy_id' => $lockedCopy->id,
                ]);

                // Prevent orphaning a previously held copy if staff checked out a different Available copy directly
                if ($previouslyHeldCopyId !== null && $previouslyHeldCopyId !== $lockedCopy->id) {
                    $this->releaseOrReassignHeldCopy($previouslyHeldCopyId, $lockedCopy->book_id);
                }

                if ($wasPending || ($previouslyHeldCopyId !== null && $previouslyHeldCopyId !== $lockedCopy->id)) {
                    $this->resequencePendingQueue($lockedCopy->book_id);
                }
            }

            $this->auditLogService->record(
                actor: $staff,
                action: 'borrowing.checked_out',
                subjectType: Borrowing::class,
                subjectId: $borrowing->id,
                after: $borrowing->toArray(),
            );

            return $borrowing->load(['member.user', 'copy.book', 'borrowedByUser']);
        });
    }

    public function returnCopy(
        Borrowing $borrowing,
        User $staff,
        CopyCondition $conditionOnReturn,
        ?string $remarks = null,
        ?string $damageOrLostFineAmount = null,
    ): ReturnRecord {
        return DB::transaction(function () use ($borrowing, $staff, $conditionOnReturn, $remarks, $damageOrLostFineAmount): ReturnRecord {
            // Canonical lock order: Book -> BookCopy -> Borrowing -> Reservation
            $copyRef = BookCopy::whereKey($borrowing->copy_id)->firstOrFail(['id', 'book_id']);
            Book::whereKey($copyRef->book_id)->lockForUpdate()->firstOrFail();
            $lockedCopy = BookCopy::whereKey($borrowing->copy_id)->lockForUpdate()->firstOrFail();
            $lockedLoan = Borrowing::whereKey($borrowing->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedLoan->status, [BorrowingStatus::Active, BorrowingStatus::Overdue], true) || $lockedLoan->returnRecord()->exists()) {
                throw new DomainException(
                    message: 'This borrowing transaction has already been returned or closed.',
                    errorCode: 'LOAN_ALREADY_CLOSED',
                    statusCode: 409,
                );
            }

            $returnDate = now();

            $returnRecord = ReturnRecord::create([
                'borrowing_id' => $lockedLoan->id,
                'processed_by' => $staff->id,
                'return_date' => $returnDate,
                'condition_on_return' => $conditionOnReturn,
                'remarks' => $remarks,
            ]);

            $newLoanStatus = $conditionOnReturn === CopyCondition::Lost
                ? BorrowingStatus::Lost
                : BorrowingStatus::Returned;

            $lockedLoan->update(['status' => $newLoanStatus]);

            // 1. Overdue fine calculation
            $overdueAmount = $this->policyService->calculateOverdueFine($lockedLoan->due_date, $returnDate);
            if ((float) $overdueAmount > 0) {
                Fine::create([
                    'borrowing_id' => $lockedLoan->id,
                    'member_id' => $lockedLoan->member_id,
                    'amount' => $overdueAmount,
                    'reason' => FineReason::Overdue,
                    'status' => FineStatus::Unpaid,
                    'assessed_at' => $returnDate,
                    'assessed_by' => $staff->id,
                ]);
            }

            // 2. Damaged or Lost book fine if applicable
            if (in_array($conditionOnReturn, [CopyCondition::Damaged, CopyCondition::Lost], true) && (float) $damageOrLostFineAmount > 0) {
                Fine::create([
                    'borrowing_id' => $lockedLoan->id,
                    'member_id' => $lockedLoan->member_id,
                    'amount' => number_format((float) $damageOrLostFineAmount, 2, '.', ''),
                    'reason' => $conditionOnReturn === CopyCondition::Lost ? FineReason::Lost : FineReason::Damaged,
                    'status' => FineStatus::Unpaid,
                    'assessed_at' => $returnDate,
                    'assessed_by' => $staff->id,
                ]);
            }

            // 3. Update physical copy status and fulfill next reservation if copy is borrowable
            if ($conditionOnReturn === CopyCondition::Lost) {
                $lockedCopy->update([
                    'condition' => CopyCondition::Lost,
                    'status' => CopyStatus::Lost,
                ]);
            } elseif ($conditionOnReturn === CopyCondition::Damaged) {
                $lockedCopy->update([
                    'condition' => CopyCondition::Damaged,
                    'status' => CopyStatus::Maintenance,
                ]);
            } else {
                $nextReservation = $this->nextEligiblePendingReservation($lockedCopy->book_id);

                if ($nextReservation) {
                    $nextReservation->update([
                        'status' => ReservationStatus::ReadyForPickup,
                        'fulfilled_copy_id' => $lockedCopy->id,
                        'expires_at' => now()->addHours($this->policyService->reservationHoldHours()),
                    ]);

                    $lockedCopy->update([
                        'condition' => $conditionOnReturn,
                        'status' => CopyStatus::ReservedHold,
                    ]);

                    $this->resequencePendingQueue($lockedCopy->book_id);

                    $nextReservation->load(['member.user', 'book', 'fulfilledCopy']);
                    $nextReservation->member?->user?->notify(new ReservationReadyForPickupNotification($nextReservation));
                } else {
                    $lockedCopy->update([
                        'condition' => $conditionOnReturn,
                        'status' => CopyStatus::Available,
                    ]);
                }
            }

            $this->auditLogService->record(
                actor: $staff,
                action: 'borrowing.returned',
                subjectType: Borrowing::class,
                subjectId: $lockedLoan->id,
                after: $returnRecord->toArray(),
            );

            return $returnRecord->load(['borrowing.fines', 'borrowing.copy.book', 'borrowing.member.user', 'processedByUser']);
        });
    }

    public function renew(Borrowing $borrowing, User $actor): Borrowing
    {
        return DB::transaction(function () use ($borrowing, $actor): Borrowing {
            // Canonical lock order: Book -> BookCopy -> Member -> Borrowing
            $copyRef = BookCopy::whereKey($borrowing->copy_id)->firstOrFail(['id', 'book_id']);
            Book::whereKey($copyRef->book_id)->lockForUpdate()->firstOrFail();
            $lockedCopy = BookCopy::whereKey($borrowing->copy_id)->lockForUpdate()->firstOrFail();
            $lockedMember = Member::with('user')->whereKey($borrowing->member_id)->lockForUpdate()->firstOrFail();
            $lockedLoan = Borrowing::whereKey($borrowing->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status !== BorrowingStatus::Active || $lockedLoan->due_date->isPast()) {
                throw new DomainException(
                    message: 'Only active, non-overdue loans can be renewed.',
                    errorCode: 'LOAN_NOT_ELIGIBLE_FOR_RENEWAL',
                    statusCode: 409,
                );
            }

            if (! $lockedMember->isActive() || ($lockedMember->user && ! $lockedMember->user->isActive())) {
                throw new DomainException(
                    message: 'Inactive or suspended members cannot renew loans.',
                    errorCode: 'MEMBER_INACTIVE',
                    statusCode: 409,
                );
            }

            $this->assertWithinUnpaidFineThreshold($lockedMember);

            $maxRenewals = $this->policyService->maxRenewals();
            if ($lockedLoan->renewed_count >= $maxRenewals) {
                throw new DomainException(
                    message: "Maximum renewal limit ({$maxRenewals}) has already been reached for this loan.",
                    errorCode: 'MAX_RENEWALS_REACHED',
                    statusCode: 409,
                );
            }

            $otherPendingReservations = Reservation::query()
                ->where('book_id', $lockedCopy->book_id)
                ->where('member_id', '!=', $lockedMember->id)
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::ReadyForPickup])
                ->exists();

            if ($otherPendingReservations) {
                throw new DomainException(
                    message: 'Cannot renew this loan because another member has placed a reservation on this book title.',
                    errorCode: 'BOOK_RESERVED_BY_OTHER',
                    statusCode: 409,
                );
            }

            $before = $lockedLoan->toArray();

            $lockedLoan->update([
                'due_date' => $lockedLoan->due_date->copy()->addDays($this->policyService->renewalDurationDays()),
                'renewed_count' => $lockedLoan->renewed_count + 1,
                'due_soon_reminded_at' => null,
            ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'borrowing.renewed',
                subjectType: Borrowing::class,
                subjectId: $lockedLoan->id,
                before: $before,
                after: $lockedLoan->fresh()?->toArray(),
            );

            return $lockedLoan->load(['member.user', 'copy.book', 'borrowedByUser']);
        });
    }

    public function markOverdueLoans(): int
    {
        $overdueLoans = Borrowing::query()
            ->with(['member.user', 'copy.book'])
            ->where('status', BorrowingStatus::Active)
            ->where('due_date', '<', now())
            ->get();

        if ($overdueLoans->isEmpty()) {
            return 0;
        }

        $markedCount = 0;

        foreach ($overdueLoans as $loan) {
            // Atomic conditional update prevents overwriting loans concurrently returned
            $updated = Borrowing::query()
                ->whereKey($loan->id)
                ->where('status', BorrowingStatus::Active)
                ->update(['status' => BorrowingStatus::Overdue]);

            if ($updated === 1) {
                $loan->status = BorrowingStatus::Overdue;
                $loan->member?->user?->notify(new OverdueLoanReminderNotification($loan));
                $markedCount++;
            }
        }

        return $markedCount;
    }

    public function sendDueSoonReminders(?int $withinHours = null): int
    {
        $hours = $withinHours ?? $this->policyService->dueSoonReminderHours();
        $now = now();
        $horizon = $now->copy()->addHours($hours);

        $dueSoonLoans = Borrowing::query()
            ->with(['member.user', 'copy.book'])
            ->where('status', BorrowingStatus::Active)
            ->whereNull('due_soon_reminded_at')
            ->whereBetween('due_date', [$now, $horizon])
            ->get();

        if ($dueSoonLoans->isEmpty()) {
            return 0;
        }

        $remindedCount = 0;

        foreach ($dueSoonLoans as $loan) {
            $updated = Borrowing::query()
                ->whereKey($loan->id)
                ->where('status', BorrowingStatus::Active)
                ->whereNull('due_soon_reminded_at')
                ->update(['due_soon_reminded_at' => $now]);

            if ($updated === 1) {
                $loan->member?->user?->notify(new DueSoonReminderNotification($loan));
                $remindedCount++;
            }
        }

        return $remindedCount;
    }

    private function assertWithinUnpaidFineThreshold(Member $lockedMember): void
    {
        $unpaidBalance = '0.00';
        $unpaidFines = $lockedMember->unpaidFines()->with('payments')->get();

        foreach ($unpaidFines as $fine) {
            $unpaidBalance = bcadd($unpaidBalance, $fine->remainingBalance(), 2);
        }

        $threshold = $this->policyService->maxUnpaidFineThreshold();

        if (bccomp($unpaidBalance, $threshold, 2) > 0) {
            throw new DomainException(
                message: sprintf('Member has unpaid fines (%s) exceeding the allowed threshold (%s).', $unpaidBalance, $threshold),
                errorCode: 'UNPAID_FINES_BLOCK',
                statusCode: 409,
            );
        }
    }

    private function nextEligiblePendingReservation(int $bookId): ?Reservation
    {
        return Reservation::query()
            ->where('book_id', $bookId)
            ->where('status', ReservationStatus::Pending)
            ->whereHas('member', function ($mq): void {
                $mq->where('membership_status', MembershipStatus::Active)
                    ->whereHas('user', fn ($uq) => $uq->where('status', UserStatus::Active));
            })
            ->orderBy('queue_position')
            ->orderBy('reservation_date')
            ->lockForUpdate()
            ->first();
    }

    private function releaseOrReassignHeldCopy(int $copyId, int $bookId): void
    {
        $heldCopy = BookCopy::whereKey($copyId)->lockForUpdate()->first();
        if (! $heldCopy || $heldCopy->status !== CopyStatus::ReservedHold) {
            return;
        }

        $nextPending = $this->nextEligiblePendingReservation($bookId);
        if ($nextPending) {
            $nextPending->update([
                'status' => ReservationStatus::ReadyForPickup,
                'fulfilled_copy_id' => $heldCopy->id,
                'expires_at' => now()->addHours($this->policyService->reservationHoldHours()),
            ]);

            $nextPending->load(['member.user', 'book', 'fulfilledCopy']);
            $nextPending->member?->user?->notify(new ReservationReadyForPickupNotification($nextPending));
        } else {
            $heldCopy->update(['status' => CopyStatus::Available]);
        }
    }

    private function resequencePendingQueue(int $bookId): void
    {
        $pending = Reservation::query()
            ->where('book_id', $bookId)
            ->where('status', ReservationStatus::Pending)
            ->orderBy('queue_position')
            ->orderBy('reservation_date')
            ->lockForUpdate()
            ->get();

        $pos = 1;
        foreach ($pending as $item) {
            if ($item->queue_position !== $pos) {
                $item->update(['queue_position' => $pos]);
            }
            $pos++;
        }
    }
}
