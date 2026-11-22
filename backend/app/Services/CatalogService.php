<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CatalogService
{
    public function __construct(public AuditLogService $auditLogService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBook(array $data, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($data, $actor): Book {
            $authorIds = Arr::pull($data, 'author_ids', []);

            if (! empty($data['isbn'])) {
                $data['isbn'] = $this->normalizeIsbn((string) $data['isbn']);
            }

            $book = Book::create($data);

            if (! empty($authorIds)) {
                $book->authors()->sync($authorIds);
            }

            $this->auditLogService->record(
                actor: $actor,
                action: 'book.created',
                subjectType: Book::class,
                subjectId: $book->id,
                after: $book->toArray(),
            );

            return $book->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBook(Book $book, array $data, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($book, $data, $actor): Book {
            $before = $book->toArray();
            $hasAuthors = array_key_exists('author_ids', $data);
            $authorIds = Arr::pull($data, 'author_ids', []);

            if (array_key_exists('isbn', $data) && $data['isbn'] !== null) {
                $data['isbn'] = $this->normalizeIsbn((string) $data['isbn']);
            }

            $book->update($data);

            if ($hasAuthors) {
                $book->authors()->sync($authorIds);
            }

            $this->auditLogService->record(
                actor: $actor,
                action: 'book.updated',
                subjectType: Book::class,
                subjectId: $book->id,
                before: $before,
                after: $book->fresh()?->toArray(),
            );

            return $book->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
        });
    }

    public function archiveBook(Book $book, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($book, $actor): Book {
            $activeCopiesCount = $book->copies()
                ->whereIn('status', [CopyStatus::Borrowed, CopyStatus::ReservedHold])
                ->count();

            if ($activeCopiesCount > 0) {
                throw new DomainException(
                    message: 'Cannot archive a book while physical copies are currently borrowed or held for reservation.',
                    errorCode: 'BOOK_HAS_ACTIVE_CIRCULATION',
                    statusCode: 409,
                );
            }

            $before = $book->toArray();
            $book->update(['archived_at' => now()]);

            $book->copies()
                ->where('status', CopyStatus::Available)
                ->update(['status' => CopyStatus::Archived]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'book.archived',
                subjectType: Book::class,
                subjectId: $book->id,
                before: $before,
                after: $book->fresh()?->toArray(),
            );

            return $book->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
        });
    }

    public function normalizeIsbn(string $isbn): string
    {
        return preg_replace('/[^0-9Xx]/', '', strtoupper(trim($isbn))) ?? '';
    }
}
