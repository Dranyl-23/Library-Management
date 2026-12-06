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

class CatalogDataSeeder extends Seeder
{
    /**
     * Seed a curated Philippine literature, history, and academic catalog idempotently.
     *
     * Existing titles, custom covers, and manually registered copies are preserved.
     * Run with: php artisan db:seed --class=CatalogDataSeeder
     */
    public function run(): void
    {
        $categories = $this->seedCategories();
        $publishers = $this->seedPublishers();
        $authors = $this->seedAuthors();

        $catalog = [
            // Fiction (pairs with existing The Pretenders & Noli Me Tangere)
            [
                'isbn' => '9789715693622',
                'title' => 'El Filibusterismo',
                'description' => 'The darker sequel to Noli Me Tangere, following the enigmatic jeweler Simoun as he returns to the Philippines to ignite revolution against colonial oppression.',
                'category' => 'Fiction',
                'publisher' => 'F. Meyer-van Loo Press',
                'publication_year' => 1891,
                'edition' => '1st Edition',
                'language' => 'Spanish',
                'authors' => ['José Rizal'],
                'cover' => 'el-filibusterismo.png',
                'copies' => [
                    ['accession' => 'ACC-2026-1001', 'barcode' => 'BC-89010001', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Main Filipiniana reading shelf'],
                    ['accession' => 'ACC-2026-1002', 'barcode' => 'BC-89010002', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                    ['accession' => 'ACC-2026-1003', 'barcode' => 'BC-89010003', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Reserve desk copy'],
                ],
            ],
            [
                'isbn' => '9789715691031',
                'title' => 'The Woman Who Had Two Navels',
                'description' => 'Nick Joaquin\'s seminal Philippine novel exploring memory, identity, and the tensions between Spanish heritage and modern postcolonial Manila.',
                'category' => 'Fiction',
                'publisher' => 'Bookmark',
                'publication_year' => 1961,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['Nick Joaquin'],
                'cover' => 'woman-two-navels.png',
                'copies' => [
                    ['accession' => 'ACC-2026-1004', 'barcode' => 'BC-89010004', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Philippine Literature section'],
                    ['accession' => 'ACC-2026-1005', 'barcode' => 'BC-89010005', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],
            [
                'isbn' => '9789711901516',
                'title' => "Dekada '70",
                'description' => 'A powerful Filipino novel following Amanda Bartolome and her five sons as they navigate family life, awakening, and resistance during the Martial Law era.',
                'category' => 'Fiction',
                'publisher' => 'Cacho Publishing House',
                'publication_year' => 1983,
                'edition' => '1st Edition',
                'language' => 'Filipino',
                'authors' => ['Lualhati Bautista'],
                'cover' => 'dekada-70.png',
                'copies' => [
                    ['accession' => 'ACC-2026-1006', 'barcode' => 'BC-89010006', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Filipiniana literature collection'],
                    ['accession' => 'ACC-2026-1007', 'barcode' => 'BC-89010007', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                    ['accession' => 'ACC-2026-1008', 'barcode' => 'BC-89010008', 'condition' => CopyCondition::Fair, 'status' => CopyStatus::Available, 'notes' => 'High-demand syllabus copy'],
                ],
            ],
            [
                'isbn' => '9789718845103',
                'title' => 'Po-on: A Novel',
                'description' => 'Chronologically the opening volume of F. Sionil José\'s Rosales Saga, tracing the Samson family\'s migration from Ilocos to Pangasinan at the close of the nineteenth century.',
                'category' => 'Fiction',
                'publisher' => 'Anvil Publishing',
                'publication_year' => 1984,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['F. Sionil José'],
                'cover' => 'po-on.png',
                'copies' => [
                    ['accession' => 'ACC-2026-1009', 'barcode' => 'BC-89010009', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Rosales Saga companion shelf'],
                    ['accession' => 'ACC-2026-1010', 'barcode' => 'BC-89010010', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],

            // Philippine History & Culture
            [
                'isbn' => '9789712720949',
                'title' => 'Rizal Without the Overcoat',
                'description' => 'Ambeth Ocampo\'s lively collection of historical essays stripping away textbook myths to reveal José Rizal\'s humor, daily habits, and human complexity.',
                'category' => 'Philippine History & Culture',
                'publisher' => 'Anvil Publishing',
                'publication_year' => 1990,
                'edition' => 'Expanded Edition',
                'language' => 'English',
                'authors' => ['Ambeth R. Ocampo'],
                'cover' => 'rizal-without-overcoat.png',
                'copies' => [
                    ['accession' => 'ACC-2026-2001', 'barcode' => 'BC-89020001', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Filipiniana history display'],
                    ['accession' => 'ACC-2026-2002', 'barcode' => 'BC-89020002', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                    ['accession' => 'ACC-2026-2003', 'barcode' => 'BC-89020003', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Reading room copy'],
                ],
            ],
            [
                'isbn' => '9789712715457',
                'title' => 'A Question of Heroes',
                'description' => 'Sharp, provocative critical essays re-examining ten central figures of the Philippine Revolution, including Rizal, Bonifacio, Aguinaldo, Mabini, and Luna.',
                'category' => 'Philippine History & Culture',
                'publisher' => 'Anvil Publishing',
                'publication_year' => 1977,
                'edition' => 'Revised Edition',
                'language' => 'English',
                'authors' => ['Nick Joaquin'],
                'cover' => 'question-of-heroes.png',
                'copies' => [
                    ['accession' => 'ACC-2026-2004', 'barcode' => 'BC-89020004', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Filipiniana history shelf'],
                    ['accession' => 'ACC-2026-2005', 'barcode' => 'BC-89020005', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],
            [
                'isbn' => '9789715501354',
                'title' => 'Barangay: Sixteenth-Century Philippine Culture and Society',
                'description' => 'William Henry Scott\'s authoritative ethnographic study reconstructing pre-colonial Visayan, Tagalog, and Mindanao societies from early historical sources.',
                'category' => 'Philippine History & Culture',
                'publisher' => 'Ateneo de Manila University Press',
                'publication_year' => 1994,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['William Henry Scott'],
                'cover' => 'barangay.png',
                'copies' => [
                    ['accession' => 'ACC-2026-2006', 'barcode' => 'BC-89020006', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Academic Filipiniana reference'],
                    ['accession' => 'ACC-2026-2007', 'barcode' => 'BC-89020007', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],

            // Computer Science & Engineering
            [
                'isbn' => '9780134494166',
                'title' => 'Clean Architecture: A Craftsman\'s Guide to Software Structure and Design',
                'description' => 'Practical principles for structuring maintainable software systems, decoupling core business rules from frameworks, databases, and delivery mechanisms.',
                'category' => 'Computer Science & Engineering',
                'publisher' => 'Addison-Wesley Professional',
                'publication_year' => 2017,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['Robert C. Martin'],
                'cover' => 'clean-architecture.png',
                'copies' => [
                    ['accession' => 'ACC-2026-3001', 'barcode' => 'BC-89030001', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Computer Science stack A2'],
                    ['accession' => 'ACC-2026-3002', 'barcode' => 'BC-89030002', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Computer Science stack A2'],
                    ['accession' => 'ACC-2026-3003', 'barcode' => 'BC-89030003', 'condition' => CopyCondition::Fair, 'status' => CopyStatus::Maintenance, 'notes' => 'Spine rebinding at conservation desk'],
                ],
            ],
            [
                'isbn' => '9781449373320',
                'title' => 'Designing Data-Intensive Applications',
                'description' => 'A comprehensive guide to the architecture of modern storage engines, replication, partitioning, consensus, and distributed stream processing.',
                'category' => 'Computer Science & Engineering',
                'publisher' => "O'Reilly Media",
                'publication_year' => 2017,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['Martin Kleppmann'],
                'cover' => 'designing-data-intensive-applications.png',
                'copies' => [
                    ['accession' => 'ACC-2026-3004', 'barcode' => 'BC-89030004', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Computer Science stack B1'],
                    ['accession' => 'ACC-2026-3005', 'barcode' => 'BC-89030005', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Computer Science stack B1'],
                    ['accession' => 'ACC-2026-3006', 'barcode' => 'BC-89030006', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Reserve shelf copy'],
                ],
            ],
            [
                'isbn' => '9780262046305',
                'title' => 'Introduction to Algorithms',
                'description' => 'The definitive academic reference covering data structures, graph algorithms, dynamic programming, greedy algorithms, and computational complexity.',
                'category' => 'Computer Science & Engineering',
                'publisher' => 'MIT Press',
                'publication_year' => 2022,
                'edition' => '4th Edition',
                'language' => 'English',
                'authors' => ['Thomas H. Cormen', 'Charles E. Leiserson'],
                'cover' => 'introduction-to-algorithms.png',
                'copies' => [
                    ['accession' => 'ACC-2026-3007', 'barcode' => 'BC-89030007', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Algorithms & theory shelf'],
                    ['accession' => 'ACC-2026-3008', 'barcode' => 'BC-89030008', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Reserve desk reference'],
                ],
            ],

            // Science & Natural History
            [
                'isbn' => '9780394502946',
                'title' => 'Cosmos',
                'description' => 'Carl Sagan\'s classic voyage across fifteen billion years of cosmic evolution, weaving astronomy, history, and the story of human scientific inquiry.',
                'category' => 'Science & Natural History',
                'publisher' => 'Random House',
                'publication_year' => 1980,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['Carl Sagan'],
                'cover' => 'cosmos.png',
                'copies' => [
                    ['accession' => 'ACC-2026-4001', 'barcode' => 'BC-89040001', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Natural Sciences gallery'],
                    ['accession' => 'ACC-2026-4002', 'barcode' => 'BC-89040002', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],
            [
                'isbn' => '9780553380163',
                'title' => 'A Brief History of Time',
                'description' => 'An accessible exploration of modern cosmology—from the Big Bang and black holes to spacetime curvature and the search for a unified theory of physics.',
                'category' => 'Science & Natural History',
                'publisher' => 'Bantam Books',
                'publication_year' => 1988,
                'edition' => '10th Anniversary Edition',
                'language' => 'English',
                'authors' => ['Stephen Hawking'],
                'cover' => 'brief-history-of-time.png',
                'copies' => [
                    ['accession' => 'ACC-2026-4003', 'barcode' => 'BC-89040003', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Physics & Astronomy shelf'],
                    ['accession' => 'ACC-2026-4004', 'barcode' => 'BC-89040004', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],

            // Philosophy & Humanities
            [
                'isbn' => '9780140449334',
                'title' => 'Meditations',
                'description' => 'The private Stoic reflections of Roman Emperor Marcus Aurelius on resilience, humility, civic duty, and maintaining clarity amid adversity.',
                'category' => 'Philosophy & Humanities',
                'publisher' => 'Penguin Classics',
                'publication_year' => 2006,
                'edition' => 'Martin Hammond Translation',
                'language' => 'English',
                'authors' => ['Marcus Aurelius'],
                'cover' => 'meditations.png',
                'copies' => [
                    ['accession' => 'ACC-2026-5001', 'barcode' => 'BC-89050001', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Humanities reading alcove'],
                    ['accession' => 'ACC-2026-5002', 'barcode' => 'BC-89050002', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                ],
            ],

            // Business & Economics
            [
                'isbn' => '9780374533557',
                'title' => 'Thinking, Fast and Slow',
                'description' => 'Nobel laureate Daniel Kahneman examines the two systems that drive human judgment—fast intuition and slow analytical reasoning—and the biases shaping our decisions.',
                'category' => 'Business & Economics',
                'publisher' => 'Farrar, Straus and Giroux',
                'publication_year' => 2011,
                'edition' => '1st Edition',
                'language' => 'English',
                'authors' => ['Daniel Kahneman'],
                'cover' => 'thinking-fast-and-slow.png',
                'copies' => [
                    ['accession' => 'ACC-2026-6001', 'barcode' => 'BC-89060001', 'condition' => CopyCondition::New, 'status' => CopyStatus::Available, 'notes' => 'Economics & Decision Science shelf'],
                    ['accession' => 'ACC-2026-6002', 'barcode' => 'BC-89060002', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'General circulation stack'],
                    ['accession' => 'ACC-2026-6003', 'barcode' => 'BC-89060003', 'condition' => CopyCondition::Good, 'status' => CopyStatus::Available, 'notes' => 'Reserve reading shelf'],
                ],
            ],
        ];

        foreach ($catalog as $entry) {
            $book = Book::updateOrCreate(
                ['isbn' => $entry['isbn']],
                [
                    'title' => $entry['title'],
                    'description' => $entry['description'],
                    'category_id' => $categories[$entry['category']]->id,
                    'publisher_id' => $publishers[$entry['publisher']]->id,
                    'publication_year' => $entry['publication_year'],
                    'edition' => $entry['edition'],
                    'language' => $entry['language'],
                ]
            );

            $authorIds = array_map(fn (string $name): int => $authors[$name]->id, $entry['authors']);
            $book->authors()->sync($authorIds);

            $this->attachSeededCover($book, $entry['cover']);

            foreach ($entry['copies'] as $copyData) {
                BookCopy::updateOrCreate(
                    ['accession_number' => $copyData['accession']],
                    [
                        'book_id' => $book->id,
                        'barcode' => $copyData['barcode'],
                        'condition' => $copyData['condition'],
                        'status' => $copyData['status'],
                        'acquired_at' => now()->toDateString(),
                        'notes' => $copyData['notes'],
                    ]
                );
            }
        }
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $definitions = [
            'Fiction' => 'Literary novels, classic Philippine fiction, and contemporary narrative works.',
            'Philippine History & Culture' => 'Historical essays, archival studies, and cultural works on the Philippines.',
            'Computer Science & Engineering' => 'Software architecture, distributed systems, algorithms, and computing fundamentals.',
            'Science & Natural History' => 'Astronomy, physics, cosmology, and popular scientific literature.',
            'Philosophy & Humanities' => 'Classical philosophy, ethics, critical theory, and the humanities.',
            'Business & Economics' => 'Behavioral economics, organizational strategy, finance, and decision science.',
        ];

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
     * @return array<string, Publisher>
     */
    private function seedPublishers(): array
    {
        $definitions = [
            'Anvil Publishing' => ['address' => 'Mandaluyong City, Philippines', 'email' => 'info@anvilpublishing.example.ph'],
            'F. Meyer-van Loo Press' => ['address' => 'Ghent, Belgium', 'email' => null],
            'Bookmark' => ['address' => 'Makati City, Philippines', 'email' => 'catalog@bookmark.example.ph'],
            'Cacho Publishing House' => ['address' => 'Mandaluyong City, Philippines', 'email' => 'editorial@cacho.example.ph'],
            'Ateneo de Manila University Press' => ['address' => 'Quezon City, Philippines', 'email' => 'unipress@ateneo.example.ph'],
            'Addison-Wesley Professional' => ['address' => 'Boston, MA, USA', 'email' => 'info@awprofessional.example.com'],
            "O'Reilly Media" => ['address' => 'Sebastopol, CA, USA', 'email' => 'info@oreilly.example.com'],
            'MIT Press' => ['address' => 'Cambridge, MA, USA', 'email' => 'mitpress@mit.example.edu'],
            'Random House' => ['address' => 'New York, NY, USA', 'email' => 'hello@randomhouse.example.com'],
            'Bantam Books' => ['address' => 'New York, NY, USA', 'email' => 'contact@bantam.example.com'],
            'Penguin Classics' => ['address' => 'London, United Kingdom', 'email' => 'classics@penguin.example.co.uk'],
            'Farrar, Straus and Giroux' => ['address' => 'New York, NY, USA', 'email' => 'info@fsgbooks.example.com'],
        ];

        $map = [];
        foreach ($definitions as $name => $meta) {
            $publisher = Publisher::firstOrCreate(
                ['name' => $name],
                [
                    'address' => $meta['address'],
                    'email' => $meta['email'],
                ]
            );
            $map[$name] = $publisher;
        }

        return $map;
    }

    /**
     * @return array<string, Author>
     */
    private function seedAuthors(): array
    {
        $definitions = [
            'José Rizal' => 'Filipino nationalist, polymath, and author of Noli Me Tangere and El Filibusterismo.',
            'F. Sionil José' => 'National Artist of the Philippines for Literature and author of the five-part Rosales Saga.',
            'Nick Joaquin' => 'National Artist of the Philippines for Literature, historian, and essayist.',
            'Lualhati Bautista' => 'Acclaimed Filipino novelist and screenwriter known for Dekada \'70 and Bata, Bata... Pa\'no Ka Ginawa?',
            'Ambeth R. Ocampo' => 'Filipino public historian, academic, and author of the Looking Back essay series.',
            'William Henry Scott' => 'Historian of pre-colonial Philippine society and the Cordillera region.',
            'Robert C. Martin' => 'Software engineer, speaker, and author of Clean Code and Clean Architecture.',
            'Martin Kleppmann' => 'Distributed systems researcher at the University of Cambridge and author of Designing Data-Intensive Applications.',
            'Thomas H. Cormen' => 'Professor of Computer Science at Dartmouth College and co-author of Introduction to Algorithms.',
            'Charles E. Leiserson' => 'Professor of Computer Science and Engineering at MIT and co-author of Introduction to Algorithms.',
            'Carl Sagan' => 'Planetary scientist, astrophysicist, and science communicator.',
            'Stephen Hawking' => 'Theoretical physicist, cosmologist, and former Lucasian Professor of Mathematics at Cambridge.',
            'Marcus Aurelius' => 'Roman Emperor (161–180 AD) and Stoic philosopher.',
            'Daniel Kahneman' => 'Psychologist, behavioral economist, and Nobel Memorial Prize laureate in Economic Sciences.',
        ];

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
