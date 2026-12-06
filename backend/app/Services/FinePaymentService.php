<?php

namespace App\Services;

use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\DomainException;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinePaymentService
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function assessFine(
        Borrowing $borrowing,
        User $staff,
        string $amount,
        FineReason $reason,
    ): Fine {
        return DB::transaction(function () use ($borrowing, $staff, $amount, $reason): Fine {
            $lockedLoan = Borrowing::whereKey($borrowing->id)->lockForUpdate()->firstOrFail();

            $amountCents = (int) round(((float) $amount) * 100);
            if ($amountCents <= 0) {
                throw new DomainException(
                    message: 'Fine amount must be greater than zero.',
                    errorCode: 'INVALID_FINE_AMOUNT',
                    statusCode: 422,
                );
            }

            $fine = Fine::create([
                'borrowing_id' => $lockedLoan->id,
                'member_id' => $lockedLoan->member_id,
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'reason' => $reason,
                'status' => FineStatus::Unpaid,
                'assessed_at' => now(),
                'assessed_by' => $staff->id,
            ]);

            $this->auditLogService->record(
                actor: $staff,
                action: 'fine.assessed',
                subjectType: Fine::class,
                subjectId: $fine->id,
                after: $fine->toArray(),
            );

            return $fine->load(['member.user:id,email,status', 'borrowing.copy.book', 'payments']);
        });
    }

    public function recordPayment(
        Fine $fine,
        User $staff,
        string $amount,
        PaymentMethod $method,
        ?string $referenceNumber = null,
    ): Payment {
        return DB::transaction(function () use ($fine, $staff, $amount, $method, $referenceNumber): Payment {
            $lockedFine = Fine::whereKey($fine->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedFine->status, [FineStatus::Paid, FineStatus::Waived], true)) {
                throw new DomainException(
                    message: 'This fine has already been fully settled or waived.',
                    errorCode: 'FINE_ALREADY_SETTLED',
                    statusCode: 409,
                );
            }

            $paymentCents = (int) round(((float) $amount) * 100);
            $remainingCents = (int) round(((float) $lockedFine->remainingBalance()) * 100);

            if ($paymentCents <= 0) {
                throw new DomainException(
                    message: 'Payment amount must be greater than zero.',
                    errorCode: 'INVALID_PAYMENT_AMOUNT',
                    statusCode: 422,
                );
            }

            if ($paymentCents > $remainingCents) {
                throw new DomainException(
                    message: sprintf('Payment amount (%.2f) cannot exceed remaining fine balance (%.2f).', $paymentCents / 100, $remainingCents / 100),
                    errorCode: 'PAYMENT_EXCEEDS_BALANCE',
                    statusCode: 422,
                );
            }

            $reference = $referenceNumber ?? $this->generateUniqueReferenceNumber();

            $payment = Payment::create([
                'fine_id' => $lockedFine->id,
                'amount' => number_format($paymentCents / 100, 2, '.', ''),
                'method' => $method,
                'reference_number' => $reference,
                'received_by' => $staff->id,
                'paid_at' => now(),
                'status' => PaymentStatus::Completed,
            ]);

            $newRemainingCents = $remainingCents - $paymentCents;
            $lockedFine->update([
                'status' => $newRemainingCents === 0 ? FineStatus::Paid : FineStatus::PartiallyPaid,
            ]);

            $this->auditLogService->record(
                actor: $staff,
                action: 'fine.payment_recorded',
                subjectType: Fine::class,
                subjectId: $lockedFine->id,
                after: $payment->toArray(),
            );

            return $payment->load(['fine.member.user', 'fine.payments', 'receivedByUser']);
        });
    }

    public function waiveFine(Fine $fine, User $admin, string $remarks): Fine
    {
        return DB::transaction(function () use ($fine, $admin, $remarks): Fine {
            $lockedFine = Fine::whereKey($fine->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedFine->status, [FineStatus::Paid, FineStatus::Waived], true)) {
                throw new DomainException(
                    message: 'Cannot waive a fine that is already paid or waived.',
                    errorCode: 'FINE_ALREADY_SETTLED',
                    statusCode: 409,
                );
            }

            $before = $lockedFine->toArray();

            $lockedFine->update([
                'status' => FineStatus::Waived,
                'waiver_remarks' => $remarks,
            ]);

            $this->auditLogService->record(
                actor: $admin,
                action: 'fine.waived',
                subjectType: Fine::class,
                subjectId: $lockedFine->id,
                before: $before,
                after: $lockedFine->fresh()?->toArray(),
            );

            return $lockedFine->load(['member.user:id,email,status', 'borrowing.copy.book', 'payments']);
        });
    }

    public function voidPayment(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason): Payment {
            $lockedFine = Fine::whereKey($payment->fine_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Voided) {
                throw new DomainException(
                    message: 'This payment has already been voided.',
                    errorCode: 'PAYMENT_ALREADY_VOIDED',
                    statusCode: 409,
                );
            }

            if ($lockedFine->status === FineStatus::Waived) {
                throw new DomainException(
                    message: 'Cannot void a payment on a fine that has already been waived.',
                    errorCode: 'FINE_ALREADY_WAIVED',
                    statusCode: 409,
                );
            }

            $before = $lockedPayment->toArray();

            $lockedPayment->update([
                'status' => PaymentStatus::Voided,
                'voided_at' => now(),
                'voided_by' => $admin->id,
                'void_reason' => $reason,
            ]);

            // Recalculate fine status based on remaining completed payments
            $remainingCompletedCents = $lockedFine->payments()
                ->where('status', PaymentStatus::Completed)
                ->get()
                ->sum(fn (Payment $p): int => (int) round(((float) $p->amount) * 100));

            $fineAmountCents = (int) round(((float) $lockedFine->amount) * 100);

            $newFineStatus = match (true) {
                $remainingCompletedCents >= $fineAmountCents => FineStatus::Paid,
                $remainingCompletedCents > 0 => FineStatus::PartiallyPaid,
                default => FineStatus::Unpaid,
            };

            $lockedFine->update(['status' => $newFineStatus]);

            $this->auditLogService->record(
                actor: $admin,
                action: 'payment.voided',
                subjectType: Payment::class,
                subjectId: $lockedPayment->id,
                before: $before,
                after: $lockedPayment->fresh()?->toArray(),
            );

            return $lockedPayment->load(['fine.member.user:id,email,status', 'fine.payments', 'receivedByUser', 'voidedByUser']);
        });
    }

    private function generateUniqueReferenceNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = sprintf('PAY-%s-%s', $datePrefix, strtoupper(bin2hex(random_bytes(4))));
            if (! Payment::where('reference_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return sprintf('PAY-%s-%s', $datePrefix, strtoupper(Str::ulid()->toBase32()));
    }
}
