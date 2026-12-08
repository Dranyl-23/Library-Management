<?php

namespace App\Services;

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\MembershipStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationHoldExpiringNotification;
use App\Notifications\ReservationReadyForPickupNotification;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        public PolicyService $policyService,
        public CirculationService $circulationService,
        public AuditLogService $auditLogService,
    ) {}

    public function placeReservation(Member $member, Book $book, ?User $actor = null): Reservation
    {
        return DB::transaction(function () use ($member, $book, $actor): Reservation {
            // Canonical lock order: Book -> BookCopy -> Member -> Reservation
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            if ($lockedBook->archived_at !== null) {
                throw new DomainException(
                    message: 'Archived books cannot be reserved.',
                    errorCode: 'BOOK_ARCHIVED',
                    statusCode: 409,
                );
            }

            $availableCopy = BookCopy::query()
                ->where('book_id', $lockedBook->id)
                ->where('status', CopyStatus::Available)
                ->lockForUpdate()
                ->first();

            $lockedMember = Member::with('user')->whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMember->isActive() || ($lockedMember->user && ! $lockedMember->user->isActive())) {
                throw new DomainException(
                    message: 'Member account is not active and cannot place reservations.',
                    errorCode: 'MEMBER_INACTIVE',
                    statusCode: 409,
                );
            }

            // Prevent duplicate active reservation for the same book
            $alreadyReserved = Reservation::query()
                ->where('member_id', $lockedMember->id)
                ->where('book_id', $lockedBook->id)
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::ReadyForPickup])
                ->lockForUpdate()
                ->exists();

            if ($alreadyReserved) {
                throw new DomainException(
                    message: 'Member already has an active reservation for this book title.',
                    errorCode: 'DUPLICATE_ACTIVE_RESERVATION',
                    statusCode: 409,
                );
            }

            // Prevent reserving a book the member currently has checked out
            $alreadyBorrowed = Borrowing::query()
                ->where('member_id', $lockedMember->id)
                ->whereIn('status', [BorrowingStatus::Active, BorrowingStatus::Overdue])
                ->whereHas('copy', fn ($q) => $q->where('book_id', $lockedBook->id))
                ->exists();

            if ($alreadyBorrowed) {
                throw new DomainException(
                    message: 'Member currently has an active loan for a copy of this book.',
                    errorCode: 'BOOK_ALREADY_BORROWED_BY_MEMBER',
                    statusCode: 409,
                );
            }

            $activeReservationsCount = $lockedMember->reservations()->active()->count();
            $maxReservations = $this->policyService->maxActiveReservations();

            if ($activeReservationsCount >= $maxReservations) {
                throw new DomainException(
                    message: "Member has reached the maximum active reservation limit ({$maxReservations}).",
                    errorCode: 'RESERVATION_LIMIT_EXCEEDED',
                    statusCode: 409,
                );
            }

            $this->assertWithinUnpaidFineThreshold($lockedMember);

            $maxQueuePos = (int) Reservation::query()
                ->where('book_id', $lockedBook->id)
                ->where('status', ReservationStatus::Pending)
                ->lockForUpdate()
                ->max('queue_position');

            if ($availableCopy && $maxQueuePos === 0) {
                $availableCopy->update(['status' => CopyStatus::ReservedHold]);

                $reservation = Reservation::create([
                    'member_id' => $lockedMember->id,
                    'book_id' => $lockedBook->id,
                    'fulfilled_copy_id' => $availableCopy->id,
                    'reservation_date' => now(),
                    'expires_at' => now()->addHours($this->policyService->reservationHoldHours()),
                    'status' => ReservationStatus::ReadyForPickup,
                    'queue_position' => 1,
                ]);
            } else {
                $reservation = Reservation::create([
                    'member_id' => $lockedMember->id,
                    'book_id' => $lockedBook->id,
                    'fulfilled_copy_id' => null,
                    'reservation_date' => now(),
                    'expires_at' => null,
                    'status' => ReservationStatus::Pending,
                    'queue_position' => $maxQueuePos + 1,
                ]);
            }

            $this->auditLogService->record(
                actor: $actor ?? $lockedMember->user,
                action: 'reservation.placed',
                subjectType: Reservation::class,
                subjectId: $reservation->id,
                after: $reservation->toArray(),
            );

            $loadedReservation = $reservation->load(['member.user', 'book', 'fulfilledCopy']);

            if ($loadedReservation->status === ReservationStatus::ReadyForPickup) {
                $loadedReservation->member?->user?->notify(new ReservationReadyForPickupNotification($loadedReservation));
            }

            return $loadedReservation;
        });
    }

    public function cancelReservation(Reservation $reservation, User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor): Reservation {
            // Canonical lock order: Book -> BookCopy -> Reservation
            Book::whereKey($reservation->book_id)->lockForUpdate()->firstOrFail();

            if ($reservation->fulfilled_copy_id) {
                BookCopy::whereKey($reservation->fulfilled_copy_id)->lockForUpdate()->first();
            }

            $lockedReservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedReservation->status, [ReservationStatus::Pending, ReservationStatus::ReadyForPickup], true)) {
                throw new DomainException(
                    message: 'Only pending or ready-for-pickup reservations can be cancelled.',
                    errorCode: 'RESERVATION_NOT_CANCELLABLE',
                    statusCode: 409,
                );
            }

            $before = $lockedReservation->toArray();
            $heldCopyId = $lockedReservation->fulfilled_copy_id;

            $lockedReservation->update([
                'status' => ReservationStatus::Cancelled,
                'fulfilled_copy_id' => null,
                'expires_at' => null,
            ]);

            if ($heldCopyId) {
                $this->releaseOrReassignHeldCopy($heldCopyId, $lockedReservation->book_id);
            }

            $this->resequenceQueue($lockedReservation->book_id);

            $this->auditLogService->record(
                actor: $actor,
                action: 'reservation.cancelled',
                subjectType: Reservation::class,
                subjectId: $lockedReservation->id,
                before: $before,
                after: $lockedReservation->fresh()?->toArray(),
            );

            return $lockedReservation->load(['member.user', 'book', 'fulfilledCopy']);
        });
    }

    public function fulfillReservation(Reservation $reservation, User $staff, ?BookCopy $copy = null): Borrowing
    {
        return DB::transaction(function () use ($reservation, $staff, $copy): Borrowing {
            // Canonical lock order: Book -> BookCopy -> Reservation
            Book::whereKey($reservation->book_id)->lockForUpdate()->firstOrFail();

            if ($copy !== null) {
                BookCopy::whereKey($copy->id)->lockForUpdate()->first();
            }
            if ($reservation->fulfilled_copy_id) {
                BookCopy::whereKey($reservation->fulfilled_copy_id)->lockForUpdate()->first();
            }

            $lockedReservation = Reservation::with('member')->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedReservation->status, [ReservationStatus::Pending, ReservationStatus::ReadyForPickup], true)) {
                throw new DomainException(
                    message: 'Only active reservations can be fulfilled.',
                    errorCode: 'RESERVATION_NOT_ACTIVE',
                    statusCode: 409,
                );
            }

            if (
                $lockedReservation->status === ReservationStatus::ReadyForPickup
                && $lockedReservation->expires_at !== null
                && $lockedReservation->expires_at->isPast()
            ) {
                throw new DomainException(
                    message: 'This reservation pickup hold has expired.',
                    errorCode: 'RESERVATION_HOLD_EXPIRED',
                    statusCode: 409,
                );
            }

            if ($copy !== null && $copy->book_id !== $lockedReservation->book_id) {
                throw new DomainException(
                    message: 'The selected physical copy does not belong to the reserved book title.',
                    errorCode: 'COPY_BOOK_MISMATCH',
                    statusCode: 422,
                );
            }

            $previouslyHeldCopyId = $lockedReservation->fulfilled_copy_id;

            $targetCopy = $copy
                ?? ($previouslyHeldCopyId ? BookCopy::whereKey($previouslyHeldCopyId)->lockForUpdate()->first() : null)
                ?? BookCopy::query()
                    ->where('book_id', $lockedReservation->book_id)
                    ->where('status', CopyStatus::Available)
                    ->lockForUpdate()
                    ->first();

            if (! $targetCopy) {
                throw new DomainException(
                    message: 'No available physical copy found to fulfill this reservation.',
                    errorCode: 'NO_COPY_AVAILABLE_FOR_RESERVATION',
                    statusCode: 409,
                );
            }

            $borrowing = $this->circulationService->checkout(
                member: $lockedReservation->member,
                copy: $targetCopy,
                staff: $staff,
            );

            // Prevent orphaning a previously held copy when fulfilling with a different available copy
            if ($previouslyHeldCopyId !== null && $previouslyHeldCopyId !== $targetCopy->id) {
                $this->releaseOrReassignHeldCopy($previouslyHeldCopyId, $lockedReservation->book_id);
            }

            $this->resequenceQueue($lockedReservation->book_id);

            return $borrowing;
        });
    }

    public function expireOverdueHolds(): int
    {
        $expiredReservations = Reservation::query()
            ->where('status', ReservationStatus::ReadyForPickup)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;

        foreach ($expiredReservations as $reservation) {
            DB::transaction(function () use ($reservation, &$count): void {
                // Canonical lock order: Book -> BookCopy -> Reservation
                Book::whereKey($reservation->book_id)->lockForUpdate()->first();
                if ($reservation->fulfilled_copy_id) {
                    BookCopy::whereKey($reservation->fulfilled_copy_id)->lockForUpdate()->first();
                }

                $locked = Reservation::whereKey($reservation->id)->lockForUpdate()->first();
                if (! $locked || $locked->status !== ReservationStatus::ReadyForPickup) {
                    return;
                }

                $heldCopyId = $locked->fulfilled_copy_id;
                $locked->update([
                    'status' => ReservationStatus::Expired,
                    'fulfilled_copy_id' => null,
                ]);

                if ($heldCopyId) {
                    $this->releaseOrReassignHeldCopy($heldCopyId, $locked->book_id);
                }

                $this->resequenceQueue($locked->book_id);

                $this->auditLogService->record(
                    actor: null,
                    action: 'reservation.expired',
                    subjectType: Reservation::class,
                    subjectId: $locked->id,
                    after: $locked->fresh()?->toArray(),
                );

                $count++;
            });
        }

        return $count;
    }

    public function sendHoldExpiringReminders(?int $withinHours = null): int
    {
        $hours = $withinHours ?? $this->policyService->holdExpiringReminderHours();
        $now = now();
        $horizon = $now->copy()->addHours($hours);

        $expiringHolds = Reservation::query()
            ->with(['member.user', 'book', 'fulfilledCopy'])
            ->where('status', ReservationStatus::ReadyForPickup)
            ->whereNull('expiry_reminded_at')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$now, $horizon])
            ->get();

        if ($expiringHolds->isEmpty()) {
            return 0;
        }

        $remindedCount = 0;

        foreach ($expiringHolds as $reservation) {
            $updated = Reservation::query()
                ->whereKey($reservation->id)
                ->where('status', ReservationStatus::ReadyForPickup)
                ->whereNull('expiry_reminded_at')
                ->update(['expiry_reminded_at' => $now]);

            if ($updated === 1) {
                $reservation->member?->user?->notify(new ReservationHoldExpiringNotification($reservation));
                $remindedCount++;
            }
        }

        return $remindedCount;
    }

    private function releaseOrReassignHeldCopy(int $copyId, int $bookId): void
    {
        $lockedCopy = BookCopy::whereKey($copyId)->lockForUpdate()->first();
        if (! $lockedCopy || $lockedCopy->status !== CopyStatus::ReservedHold) {
            return;
        }

        $nextPending = Reservation::query()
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

        if ($nextPending) {
            $nextPending->update([
                'status' => ReservationStatus::ReadyForPickup,
                'fulfilled_copy_id' => $lockedCopy->id,
                'expires_at' => now()->addHours($this->policyService->reservationHoldHours()),
            ]);

            $nextPending->load(['member.user', 'book', 'fulfilledCopy']);
            $nextPending->member?->user?->notify(new ReservationReadyForPickupNotification($nextPending));
        } else {
            $lockedCopy->update(['status' => CopyStatus::Available]);
        }
    }

    private function resequenceQueue(int $bookId): void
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
}
