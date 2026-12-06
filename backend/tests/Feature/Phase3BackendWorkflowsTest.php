<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Member;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\FinePaymentService;
use App\Services\MemberService;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

test('complete borrowing, renewal, reservation queue, overdue return, fine assessment, and payment lifecycle works atomically', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $admin = User::where('email', 'admin@library.local')->firstOrFail();

    $memberService = app(MemberService::class);
    $circulationService = app(CirculationService::class);
    $reservationService = app(ReservationService::class);
    $finePaymentService = app(FinePaymentService::class);

    $memberA = Member::firstOrFail();
    $memberB = $memberService->registerMember([
        'email' => 'maria.santos@library.local',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'contact_number' => '+63 918 555 0101',
        'address' => 'Quezon City, Philippines',
        'course' => 'BS Computer Science',
        'year_level' => '4th Year',
    ], $staff);

    // Pick a book and leave only 1 available copy
    $book = Book::firstOrFail();
    $copies = $book->copies()->get();
    $copy = $copies->first();
    $book->copies()->where('id', '!=', $copy->id)->update(['status' => CopyStatus::Maintenance]);

    // 1. Checkout copy to Member A
    $loan = $circulationService->checkout($memberA, $copy, $staff);
    expect($loan->status)->toBe(BorrowingStatus::Active)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Borrowed);

    // 2. Member A renews the loan once (allowed since no reservation queue exists yet)
    $renewed = $circulationService->renew($loan, $staff);
    expect($renewed->renewed_count)->toBe(1);

    // 3. Second renewal must fail with MAX_RENEWALS_REACHED
    expect(fn () => $circulationService->renew($renewed, $staff))
        ->toThrow(DomainException::class);

    // 4. Member B places a reservation on the book while no copies are available -> Pending queue_position 1
    $reservation = $reservationService->placeReservation($memberB, $book, $memberB->user);
    expect($reservation->status)->toBe(ReservationStatus::Pending)
        ->and($reservation->queue_position)->toBe(1);

    // 5. Simulate loan becoming 3 days overdue and process return
    $loan->update([
        'borrow_date' => now()->subDays(18),
        'due_date' => now()->subDays(3),
    ]);

    $returnRecord = $circulationService->returnCopy($loan, $staff, CopyCondition::Good, 'Returned 3 days late');
    expect($returnRecord->borrowing->status)->toBe(BorrowingStatus::Returned);

    // Copy must automatically transition to ReservedHold for Member B's queued reservation!
    expect($copy->fresh()->status)->toBe(CopyStatus::ReservedHold)
        ->and($reservation->fresh()->status)->toBe(ReservationStatus::ReadyForPickup)
        ->and($reservation->fresh()->fulfilled_copy_id)->toBe($copy->id);

    // Overdue fine of 3 days * 10.00 = 30.00 must be assessed
    $fine = $loan->fines()->firstOrFail();
    expect($fine->amount)->toBe('30.00')
        ->and($fine->status)->toBe(FineStatus::Unpaid);

    // 6. Member A cannot checkout while having unpaid fine > threshold (0.00)
    $otherCopy = BookCopy::where('id', '!=', $copy->id)->firstOrFail();
    $otherCopy->update(['status' => CopyStatus::Available]);
    expect(fn () => $circulationService->checkout($memberA, $otherCopy, $staff))
        ->toThrow(DomainException::class);

    // 7. Partial payment of 10.00 transitions fine to PartiallyPaid, then 20.00 transitions to Paid
    $finePaymentService->recordPayment($fine, $staff, '10.00', PaymentMethod::Cash);
    expect($fine->fresh()->status)->toBe(FineStatus::PartiallyPaid)
        ->and($fine->fresh()->remainingBalance())->toBe('20.00');

    $finePaymentService->recordPayment($fine, $staff, '20.00', PaymentMethod::Cash);
    expect($fine->fresh()->status)->toBe(FineStatus::Paid)
        ->and($fine->fresh()->remainingBalance())->toBe('0.00');

    // 8. Fulfill Member B's reservation into an active borrowing
    $memberBLoan = $reservationService->fulfillReservation($reservation->fresh(), $staff);
    expect($memberBLoan->member_id)->toBe($memberB->id)
        ->and($memberBLoan->copy_id)->toBe($copy->id)
        ->and($reservation->fresh()->status)->toBe(ReservationStatus::Fulfilled);
});
