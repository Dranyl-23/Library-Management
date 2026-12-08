<?php

namespace App\Services;

use App\Enums\PurchaseRequestStatus;
use App\Exceptions\DomainException;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notifications\PurchaseRequestStatusNotification;
use Illuminate\Support\Facades\DB;

class PurchaseRequestService
{
    public function __construct(
        public CatalogService $catalogService,
        public AuditLogService $auditLogService,
        public StaffAlertService $staffAlertService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $requester): PurchaseRequest
    {
        $purchaseRequest = DB::transaction(function () use ($data, $requester): PurchaseRequest {
            $requester->loadMissing('member');

            $purchaseRequest = PurchaseRequest::create([
                'requested_by_user_id' => $requester->id,
                'member_id' => $requester->member?->id,
                'title' => $data['title'],
                'author' => $data['author'] ?? null,
                'isbn' => isset($data['isbn']) ? $this->catalogService->normalizeIsbn((string) $data['isbn']) : null,
                'publisher' => $data['publisher'] ?? null,
                'publication_year' => $data['publication_year'] ?? null,
                'estimated_price' => isset($data['estimated_price']) ? number_format((float) $data['estimated_price'], 2, '.', '') : null,
                'justification' => $data['justification'] ?? null,
                'status' => PurchaseRequestStatus::Pending,
            ]);

            $this->auditLogService->record(
                actor: $requester,
                action: 'purchase_request.created',
                subjectType: PurchaseRequest::class,
                subjectId: $purchaseRequest->id,
                after: $purchaseRequest->toArray(),
            );

            return $purchaseRequest->load(['requester:id,name,email', 'reviewer:id,name', 'createdBook:id,title,isbn']);
        });

        $this->staffAlertService->notifyPurchaseRequestSubmitted($purchaseRequest, $requester);

        return $purchaseRequest;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function transition(PurchaseRequest $purchaseRequest, PurchaseRequestStatus $targetStatus, User $staff, array $data = []): PurchaseRequest
    {
        return DB::transaction(function () use ($purchaseRequest, $targetStatus, $staff, $data): PurchaseRequest {
            $locked = PurchaseRequest::with('requester')->whereKey($purchaseRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->requested_by_user_id === $staff->id && ! $staff->isAdmin()) {
                throw new DomainException(
                    message: 'Staff members cannot approve, order, receive, or reject their own purchase request.',
                    errorCode: 'SELF_REVIEW_FORBIDDEN',
                    statusCode: 403,
                );
            }

            $allowedFrom = match ($targetStatus) {
                PurchaseRequestStatus::Approved => [PurchaseRequestStatus::Pending],
                PurchaseRequestStatus::Ordered => [PurchaseRequestStatus::Pending, PurchaseRequestStatus::Approved],
                PurchaseRequestStatus::Received => [PurchaseRequestStatus::Approved, PurchaseRequestStatus::Ordered],
                PurchaseRequestStatus::Rejected => [PurchaseRequestStatus::Pending, PurchaseRequestStatus::Approved],
                default => [],
            };

            if (! in_array($locked->status, $allowedFrom, true)) {
                throw new DomainException(
                    message: "Cannot transition purchase request from [{$locked->status->value}] to [{$targetStatus->value}].",
                    errorCode: 'INVALID_PURCHASE_REQUEST_TRANSITION',
                    statusCode: 409,
                );
            }

            $before = $locked->toArray();

            $updates = [
                'status' => $targetStatus,
                'reviewed_by' => $staff->id,
                'reviewed_at' => now(),
            ];

            if (array_key_exists('review_notes', $data) && $data['review_notes'] !== null) {
                $updates['review_notes'] = $data['review_notes'];
            }

            if (array_key_exists('estimated_price', $data) && $data['estimated_price'] !== null) {
                $updates['estimated_price'] = number_format((float) $data['estimated_price'], 2, '.', '');
            }

            if ($targetStatus === PurchaseRequestStatus::Received && ! empty($data['create_catalog_book']) && $locked->created_book_id === null) {
                $publisherId = null;
                if ($locked->publisher) {
                    $publisher = Publisher::firstOrCreate(['name' => $locked->publisher]);
                    $publisherId = $publisher->id;
                }

                $authorIds = [];
                if ($locked->author) {
                    $author = Author::firstOrCreate(['name' => $locked->author]);
                    $authorIds[] = $author->id;
                }

                $isbn = $locked->isbn ? $this->catalogService->normalizeIsbn($locked->isbn) : null;
                if ($isbn && Book::where('isbn', $isbn)->exists()) {
                    $isbn = null;
                }

                $book = $this->catalogService->createBook([
                    'isbn' => $isbn,
                    'title' => $locked->title,
                    'description' => $locked->justification,
                    'category_id' => (int) $data['category_id'],
                    'publisher_id' => $publisherId,
                    'publication_year' => $locked->publication_year,
                    'author_ids' => $authorIds,
                ], $staff);

                $updates['created_book_id'] = $book->id;
            }

            $locked->update($updates);

            $this->auditLogService->record(
                actor: $staff,
                action: 'purchase_request.'.$targetStatus->value,
                subjectType: PurchaseRequest::class,
                subjectId: $locked->id,
                before: $before,
                after: $locked->fresh()?->toArray(),
            );

            $locked->requester?->notify(new PurchaseRequestStatusNotification($locked));

            return $locked->load(['requester:id,name,email', 'reviewer:id,name', 'createdBook:id,title,isbn']);
        });
    }
}
