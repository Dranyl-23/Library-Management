<?php

namespace Database\Seeders;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CatalogDataSeeder extends Seeder
{
    /**
     * Seed the curated 108-book library catalog idempotently from JSON.
     *
     * Existing titles, custom user-uploaded covers, and manually registered copies are preserved.
     * Run with: php artisan db:seed --class=CatalogDataSeeder
     */
    public function run(): void
    {
        $datasetPath = database_path('seeders/data/catalog_books.json');
        if (! is_file($datasetPath)) {
            throw new RuntimeException("Catalog dataset file not found at {$datasetPath}.");
        }

        /** @var array{
         *     categories: array<string, string>,
         *     publishers: array<string, array{address?: ?string, email?: ?string}>,
         *     authors: array<string, string>,
         *     books: list<array{
         *         isbn: ?string,
         *         title: string,
         *         authors: list<string>,
         *         category: string,
         *         publisher: string,
         *         publication_year: int,
         *         edition: string,
         *         language: string,
         *         description: string,
         *         cover: string,
         *         copies: list<array{
         *             accession: string,
         *             barcode: string,
         *             condition: string,
         *             status: string,
         *             notes: ?string
         *         }>
         *     }>
         * } $dataset
         */
        $dataset = json_decode((string) file_get_contents($datasetPath), true, 512, JSON_THROW_ON_ERROR);

        $categories = $this->seedCategories($dataset['categories']);
        $publishers = $this->seedPublishers($dataset['publishers']);
        $authors = $this->seedAuthors($dataset['authors']);

        foreach ($dataset['books'] as $entry) {
            $book = Book::query()
                ->where(function ($query) use ($entry): void {
                    if ($entry['isbn']) {
                        $query->where('isbn', $entry['isbn'])
                            ->orWhere('title', $entry['title']);
                    } else {
                        $query->where('title', $entry['title']);
                    }
                })
                ->first();

            $attributes = [
                'isbn' => $entry['isbn'],
                'title' => $entry['title'],
                'description' => $entry['description'],
                'category_id' => $categories[$entry['category']]->id,
                'publisher_id' => $publishers[$entry['publisher']]->id,
                'publication_year' => $entry['publication_year'],
                'edition' => $entry['edition'],
                'language' => $entry['language'],
            ];

            if ($book) {
                $book->update($attributes);
            } else {
                $book = Book::create($attributes);
            }

            $authorIds = array_map(fn (string $name): int => $authors[$name]->id, $entry['authors']);
            $book->authors()->sync($authorIds);

            $this->attachSeededCover($book, $entry['cover']);

            foreach ($entry['copies'] as $copyData) {
                BookCopy::updateOrCreate(
                    ['accession_number' => $copyData['accession']],
                    [
                        'book_id' => $book->id,
                        'barcode' => $copyData['barcode'],
                        'condition' => CopyCondition::from($copyData['condition']),
                        'status' => CopyStatus::from($copyData['status']),
                        'acquired_at' => now()->toDateString(),
                        'notes' => $copyData['notes'],
                    ]
                );
            }
        }
    }

    /**
     * @param  array<string, string>  $definitions
     * @return array<string, Category>
     */
    private function seedCategories(array $definitions): array
    {
        $map = [];
        foreach ($definitions as $name => $description) {
            $category = Category::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );

            if (! $category->description) {
                $category->update(['description' => $description]);
            }

            $map[$name] = $category;
        }

        return $map;
    }

    /**
     * @param  array<string, array{address?: ?string, email?: ?string}>  $definitions
     * @return array<string, Publisher>
     */
    private function seedPublishers(array $definitions): array
    {
        $map = [];
        foreach ($definitions as $name => $meta) {
            $publisher = Publisher::firstOrCreate(
                ['name' => $name],
                [
                    'address' => $meta['address'] ?? null,
                    'email' => $meta['email'] ?? null,
                ]
            );

            $map[$name] = $publisher;
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $definitions
     * @return array<string, Author>
     */
    private function seedAuthors(array $definitions): array
    {
        $map = [];
        foreach ($definitions as $name => $biography) {
            $author = Author::firstOrCreate(
                ['name' => $name],
                ['biography' => $biography]
            );

            if (! $author->biography) {
                $author->update(['biography' => $biography]);
            }

            $map[$name] = $author;
        }

        return $map;
    }

    private function attachSeededCover(Book $book, string $coverFilename): void
    {
        $sourcePath = database_path('seeders/assets/book-covers/'.$coverFilename);
        if (! is_file($sourcePath)) {
            return;
        }

        $storagePath = 'book-covers/seed-'.$coverFilename;
        $contents = file_get_contents($sourcePath);
        if ($contents === false) {
            return;
        }

        Storage::disk('public')->put($storagePath, $contents);

        // Preserve any custom user-uploaded cover while ensuring seeded covers are attached
        if (! $book->cover_image_path || str_starts_with($book->cover_image_path, 'book-covers/seed-')) {
            $book->update(['cover_image_path' => $storagePath]);
        }
    }
}
