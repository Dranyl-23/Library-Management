<?php

namespace App\Services;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            $activeCopiesCount = $lockedBook->copies()
                ->whereIn('status', [CopyStatus::Borrowed, CopyStatus::ReservedHold])
                ->lockForUpdate()
                ->count();

            if ($activeCopiesCount > 0) {
                throw new DomainException(
                    message: 'Cannot archive a book while physical copies are currently borrowed or held for reservation.',
                    errorCode: 'BOOK_HAS_ACTIVE_CIRCULATION',
                    statusCode: 409,
                );
            }

            $before = $lockedBook->toArray();
            $lockedBook->update(['archived_at' => now()]);

            $lockedBook->copies()
                ->where('status', CopyStatus::Available)
                ->update(['status' => CopyStatus::Archived]);

            Reservation::query()
                ->where('book_id', $lockedBook->id)
                ->where('status', ReservationStatus::Pending)
                ->update([
                    'status' => ReservationStatus::Cancelled,
                    'fulfilled_copy_id' => null,
                    'expires_at' => null,
                ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'book.archived',
                subjectType: Book::class,
                subjectId: $lockedBook->id,
                before: $before,
                after: $lockedBook->fresh()?->toArray(),
            );

            return $lockedBook->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
        });
    }

    public function restoreBook(Book $book, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($book, $actor): Book {
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            if ($lockedBook->archived_at === null) {
                throw new DomainException(
                    message: 'This book title is already active and not archived.',
                    errorCode: 'BOOK_NOT_ARCHIVED',
                    statusCode: 409,
                );
            }

            $before = $lockedBook->toArray();
            $lockedBook->update(['archived_at' => null]);

            $lockedBook->copies()
                ->where('status', CopyStatus::Archived)
                ->whereIn('condition', [
                    CopyCondition::New->value,
                    CopyCondition::Good->value,
                    CopyCondition::Fair->value,
                ])
                ->update(['status' => CopyStatus::Available]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'book.restored',
                subjectType: Book::class,
                subjectId: $lockedBook->id,
                before: $before,
                after: $lockedBook->fresh()?->toArray(),
            );

            return $lockedBook->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
        });
    }

    public function uploadCover(Book $book, UploadedFile $file, ?User $actor = null): Book
    {
        $realPath = $file->getRealPath();
        $detectedMime = ($realPath !== false && is_file($realPath) && class_exists(finfo::class))
            ? (new finfo(FILEINFO_MIME_TYPE))->file($realPath)
            : null;
        $mimeType = strtolower((string) ($detectedMime ?: $file->getMimeType() ?: ''));
        $extension = match ($mimeType) {
            'image/jpeg', 'image/pjpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new DomainException(
                message: 'Unsupported cover image MIME type. Only JPEG, PNG, and WebP images are permitted.',
                errorCode: 'INVALID_COVER_IMAGE',
                statusCode: 422,
            ),
        };

        $filename = sprintf('book-%d-%s.%s', $book->id, Str::uuid()->toString(), $extension);
        $path = $file->storeAs('book-covers', $filename, 'public');

        if (! is_string($path) || $path === '') {
            throw new DomainException(
                message: 'Failed to store uploaded book cover image.',
                errorCode: 'COVER_UPLOAD_FAILED',
                statusCode: 500,
            );
        }

        try {
            return DB::transaction(function () use ($book, $path, $actor): Book {
                $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
                $before = $lockedBook->toArray();
                $oldPath = $lockedBook->cover_image_path;

                $lockedBook->update(['cover_image_path' => $path]);

                if ($oldPath && $oldPath !== $path) {
                    DB::afterCommit(static function () use ($oldPath): void {
                        if (Storage::disk('public')->exists($oldPath)) {
                            Storage::disk('public')->delete($oldPath);
                        }
                    });
                }

                $this->auditLogService->record(
                    actor: $actor,
                    action: 'book.cover_updated',
                    subjectType: Book::class,
                    subjectId: $lockedBook->id,
                    before: $before,
                    after: $lockedBook->fresh()?->toArray(),
                );

                return $lockedBook->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
            });
        } catch (\Throwable $e) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }
    }

    public function removeCover(Book $book, ?User $actor = null): Book
    {
        return DB::transaction(function () use ($book, $actor): Book {
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
            $before = $lockedBook->toArray();
            $oldPath = $lockedBook->cover_image_path;

            $lockedBook->update(['cover_image_path' => null]);

            if ($oldPath) {
                DB::afterCommit(static function () use ($oldPath): void {
                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                });
            }

            $this->auditLogService->record(
                actor: $actor,
                action: 'book.cover_removed',
                subjectType: Book::class,
                subjectId: $lockedBook->id,
                before: $before,
                after: $lockedBook->fresh()?->toArray(),
            );

            return $lockedBook->load(['category', 'publisher', 'authors'])->loadCount(['copies as total_copies_count', 'availableCopies as available_copies_count']);
        });
    }

    public function normalizeIsbn(string $isbn): string
    {
        return preg_replace('/[^0-9Xx]/', '', strtoupper(trim($isbn))) ?? '';
    }
}
