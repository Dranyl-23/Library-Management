<?php

namespace App\Services;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(public AuditLogService $auditLogService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function registerCopy(array $data, ?User $actor = null): BookCopy
    {
        return DB::transaction(function () use ($data, $actor): BookCopy {
            $book = Book::whereKey($data['book_id'])->lockForUpdate()->firstOrFail();

            if ($book->archived_at !== null) {
                throw new DomainException(
                    message: 'Cannot register a new physical copy for an archived book title.',
                    errorCode: 'BOOK_ARCHIVED',
                    statusCode: 409,
                );
            }

            $requestedStatus = $data['status'] ?? CopyStatus::Available->value;
            $statusVal = $requestedStatus instanceof CopyStatus ? $requestedStatus->value : (string) $requestedStatus;

            if (in_array($statusVal, [CopyStatus::Borrowed->value, CopyStatus::ReservedHold->value], true)) {
                throw new DomainException(
                    message: 'New physical copies cannot be created directly in borrowed or reserved_hold status.',
                    errorCode: 'INVALID_COPY_STATUS_TRANSITION',
                    statusCode: 409,
                );
            }

            $copy = BookCopy::create([
                'book_id' => $book->id,
                'accession_number' => trim((string) $data['accession_number']),
                'barcode' => isset($data['barcode']) ? trim((string) $data['barcode']) : null,
                'condition' => $data['condition'] ?? 'good',
                'status' => $statusVal,
                'acquired_at' => $data['acquired_at'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'book_copy.registered',
                subjectType: BookCopy::class,
                subjectId: $copy->id,
                after: $copy->toArray(),
            );

            return $copy->load('book');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCopy(BookCopy $copy, array $data, ?User $actor = null): BookCopy
    {
        return DB::transaction(function () use ($copy, $data, $actor): BookCopy {
            // Canonical lock order: Book -> BookCopy
            $lockedBook = Book::whereKey($copy->book_id)->lockForUpdate()->firstOrFail();
            $lockedCopy = BookCopy::whereKey($copy->id)->lockForUpdate()->firstOrFail();

            $targetStatus = array_key_exists('status', $data)
                ? ($data['status'] instanceof CopyStatus ? $data['status']->value : (string) $data['status'])
                : $lockedCopy->status->value;
            $targetCondition = array_key_exists('condition', $data)
                ? ($data['condition'] instanceof CopyCondition ? $data['condition']->value : (string) $data['condition'])
                : $lockedCopy->condition->value;

            if ($targetStatus === CopyStatus::Available->value && $lockedBook->archived_at !== null) {
                throw new DomainException(
                    message: 'Cannot mark a copy of an archived book title as available. Restore the book title first.',
                    errorCode: 'BOOK_ARCHIVED',
                    statusCode: 409,
                );
            }

            if ($targetStatus === CopyStatus::Available->value && $targetCondition === CopyCondition::Lost->value) {
                throw new DomainException(
                    message: 'A physical copy marked as lost cannot have an available status.',
                    errorCode: 'INVALID_COPY_CONDITION_STATUS',
                    statusCode: 422,
                );
            }

            if (array_key_exists('status', $data)) {
                $newStatus = $targetStatus;

                if ($lockedCopy->status === CopyStatus::Borrowed && $newStatus !== CopyStatus::Borrowed->value) {
                    throw new DomainException(
                        message: 'Cannot manually change status of a currently borrowed copy. Process a return first.',
                        errorCode: 'COPY_CURRENTLY_BORROWED',
                        statusCode: 409,
                    );
                }

                if ($newStatus === CopyStatus::Borrowed->value && $lockedCopy->status !== CopyStatus::Borrowed) {
                    throw new DomainException(
                        message: 'Copy status cannot be set to borrowed manually. Use the checkout workflow.',
                        errorCode: 'INVALID_COPY_STATUS_TRANSITION',
                        statusCode: 409,
                    );
                }

                if ($lockedCopy->status === CopyStatus::ReservedHold && $newStatus !== CopyStatus::ReservedHold->value) {
                    throw new DomainException(
                        message: 'Cannot manually change status of a copy held for reservation. Cancel or fulfill the reservation first.',
                        errorCode: 'COPY_CURRENTLY_RESERVED',
                        statusCode: 409,
                    );
                }

                if ($newStatus === CopyStatus::ReservedHold->value && $lockedCopy->status !== CopyStatus::ReservedHold) {
                    throw new DomainException(
                        message: 'Copy status cannot be set to reserved_hold manually. Use the reservations workflow.',
                        errorCode: 'INVALID_COPY_STATUS_TRANSITION',
                        statusCode: 409,
                    );
                }
            }

            $before = $lockedCopy->toArray();
            $lockedCopy->update($data);

            $this->auditLogService->record(
                actor: $actor,
                action: 'book_copy.updated',
                subjectType: BookCopy::class,
                subjectId: $lockedCopy->id,
                before: $before,
                after: $lockedCopy->fresh()?->toArray(),
            );

            return $lockedCopy->load('book');
        });
    }
}
