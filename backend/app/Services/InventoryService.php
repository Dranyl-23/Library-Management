<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Exceptions\DomainException;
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
            $copy = BookCopy::create([
                'book_id' => $data['book_id'],
                'accession_number' => trim((string) $data['accession_number']),
                'barcode' => isset($data['barcode']) ? trim((string) $data['barcode']) : null,
                'condition' => $data['condition'] ?? 'good',
                'status' => $data['status'] ?? CopyStatus::Available->value,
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
            $lockedCopy = BookCopy::whereKey($copy->id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('status', $data)) {
                $newStatus = $data['status'] instanceof CopyStatus ? $data['status']->value : (string) $data['status'];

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
