<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Publisher;
use App\Models\Role;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\CirculationService;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

test('official sanctum issues expiring bearer tokens and rejects expired tokens', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@library.local',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => ['user', 'token', 'expires_at'],
        ]);

    $token = $response->json('data.token');
    expect($token)->toContain('|lc_');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/me')
        ->assertOk();

    // Force-expire the token and verify Sanctum rejects it on a fresh request
    PersonalAccessToken::query()->update(['expires_at' => now()->subMinute()]);
    Auth::forgetGuards();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('password update revokes other active tokens and account suspension revokes all tokens immediately', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();

    $sessionOne = $librarian->createToken('desktop')->plainTextToken;
    $sessionTwo = $librarian->createToken('tablet')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$sessionOne}")
        ->putJson('/api/v1/auth/password', [
            'current_password' => 'password',
            'password' => 'new-secure-pass',
            'password_confirmation' => 'new-secure-pass',
        ])
        ->assertOk();

    // Token from other device must be revoked; current token remains active
    expect($librarian->tokens()->count())->toBe(1);

    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$sessionTwo}")
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$sessionOne}")
        ->getJson('/api/v1/auth/me')
        ->assertOk();

    // Admin suspends librarian -> all remaining tokens are deleted immediately
    Auth::forgetGuards();
    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/v1/users/{$librarian->id}", [
            'status' => UserStatus::Suspended->value,
        ])
        ->assertOk();

    expect($librarian->tokens()->count())->toBe(0);

    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$sessionOne}")
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('creating users and registering members triggers email verification and revokes tokens on member suspension', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarianRole = Role::where('slug', 'librarian')->firstOrFail();

    $userRes = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/users', [
            'role_id' => $librarianRole->id,
            'name' => 'Verified Staff',
            'email' => 'verified.staff@library.local',
            'password' => 'securepass123',
        ]);

    $userRes->assertCreated();
    $createdUser = User::where('email', 'verified.staff@library.local')->firstOrFail();
    expect($createdUser->email_verified_at)->toBeNull();
    Notification::assertSentTo($createdUser, VerifyEmailNotification::class);

    $memberRes = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/members', [
            'email' => 'verified.member@library.local',
            'first_name' => 'Elena',
            'last_name' => 'Reyes',
            'contact_number' => '+63 917 555 2222',
            'address' => 'Makati City',
        ]);

    $memberRes->assertCreated();
    $member = Member::whereHas('user', fn ($q) => $q->where('email', 'verified.member@library.local'))
        ->with('user')
        ->firstOrFail();
    expect($member->user->email_verified_at)->toBeNull();
    Notification::assertSentTo($member->user, VerifyEmailNotification::class);

    $member->user->createToken('member-spa');
    expect($member->user->tokens()->count())->toBe(1);

    $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/v1/members/{$member->id}", [
            'membership_status' => MembershipStatus::Suspended->value,
        ])
        ->assertOk();

    expect($member->user->tokens()->count())->toBe(0);
});

test('hyphenated duplicate ISBNs are normalized before validation and rejected with 422', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $category = Category::firstOrFail();

    // Seeded Clean Architecture ISBN is 9780134494166
    $this->actingAs($librarian, 'sanctum')
        ->postJson('/api/v1/books', [
            'isbn' => '978-0-13-449416-6',
            'title' => 'Duplicate Hyphenated ISBN Book',
            'category_id' => $category->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['isbn']);

    $created = $this->actingAs($librarian, 'sanctum')
        ->postJson('/api/v1/books', [
            'isbn' => '978-0-201-63361-0',
            'title' => 'Design Patterns',
            'category_id' => $category->id,
        ]);

    $created->assertCreated()
        ->assertJsonPath('data.isbn', '9780201633610');
});

test('category, author, and publisher CRUD operations write audit logs and protect in-use records', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();

    $catCreate = $this->actingAs($librarian, 'sanctum')
        ->postJson('/api/v1/categories', ['name' => 'Artificial Intelligence', 'description' => 'ML and AI'])
        ->assertCreated();
    $catId = $catCreate->json('data.id');

    $this->actingAs($librarian, 'sanctum')
        ->putJson("/api/v1/categories/{$catId}", ['name' => 'AI & Machine Learning'])
        ->assertOk()
        ->assertJsonPath('data.name', 'AI & Machine Learning');

    $this->actingAs($librarian, 'sanctum')
        ->deleteJson("/api/v1/categories/{$catId}")
        ->assertNoContent();

    // Attempting to delete a category with books returns 409 conflict
    $usedCategory = Category::has('books')->firstOrFail();
    $this->actingAs($librarian, 'sanctum')
        ->deleteJson("/api/v1/categories/{$usedCategory->id}")
        ->assertConflict()
        ->assertJsonPath('error_code', 'CATEGORY_IN_USE');

    // Author & Publisher audit logs
    $authorRes = $this->actingAs($librarian, 'sanctum')
        ->postJson('/api/v1/authors', ['name' => 'Eric Evans'])
        ->assertCreated();
    $this->actingAs($librarian, 'sanctum')
        ->deleteJson('/api/v1/authors/'.$authorRes->json('data.id'))
        ->assertNoContent();

    $pubRes = $this->actingAs($librarian, 'sanctum')
        ->postJson('/api/v1/publishers', ['name' => "O'Reilly Media"])
        ->assertCreated();
    $this->actingAs($librarian, 'sanctum')
        ->deleteJson('/api/v1/publishers/'.$pubRes->json('data.id'))
        ->assertNoContent();

    expect(AuditLog::whereIn('action', ['category.created', 'category.updated', 'category.deleted', 'author.created', 'publisher.created'])->count())
        ->toBeGreaterThanOrEqual(5);
});

test('fulfilling a reservation rejects a physical copy belonging to another book title', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = Member::firstOrFail();
    $books = Book::with('copies')->take(2)->get();

    $bookOne = $books[0];
    $bookTwoCopy = $books[1]->copies->firstOrFail();

    $reservation = app(ReservationService::class)->placeReservation($member, $bookOne, $member->user);

    $this->actingAs($staff, 'sanctum')
        ->postJson("/api/v1/reservations/{$reservation->id}/fulfill", [
            'copy_id' => $bookTwoCopy->id,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'COPY_BOOK_MISMATCH');
});

test('staff can assess manual fines, members are forbidden, and fine listing avoids N+1 payment queries', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = Member::with('user')->firstOrFail();
    $copy = BookCopy::firstOrFail();

    $loan = app(CirculationService::class)->checkout($member, $copy, $staff);

    // Member cannot manually assess fines
    $this->actingAs($member->user, 'sanctum')
        ->postJson('/api/v1/fines', [
            'borrowing_id' => $loan->id,
            'amount' => '50.00',
            'reason' => FineReason::Damaged->value,
        ])
        ->assertForbidden();

    // Staff assesses manual fine
    $fineRes = $this->actingAs($staff, 'sanctum')
        ->postJson('/api/v1/fines', [
            'borrowing_id' => $loan->id,
            'amount' => '150.00',
            'reason' => FineReason::Damaged->value,
        ]);

    $fineRes->assertCreated()
        ->assertJsonPath('data.amount', '150.00')
        ->assertJsonPath('data.remaining_balance', '150.00')
        ->assertJsonPath('data.reason', 'damaged');

    // Create 5 more fines with partial payments and verify GET /fines does not issue N+1 SUM queries
    for ($i = 0; $i < 5; $i++) {
        $f = Fine::create([
            'borrowing_id' => $loan->id,
            'member_id' => $member->id,
            'amount' => '40.00',
            'reason' => FineReason::Overdue,
            'status' => FineStatus::PartiallyPaid,
            'assessed_at' => now(),
            'assessed_by' => $staff->id,
        ]);

        Payment::create([
            'fine_id' => $f->id,
            'amount' => '15.00',
            'method' => PaymentMethod::Cash,
            'reference_number' => "PAY-N1-{$i}",
            'received_by' => $staff->id,
            'paid_at' => now(),
            'status' => PaymentStatus::Completed,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $listRes = $this->actingAs($staff, 'sanctum')
        ->getJson('/api/v1/fines?per_page=20')
        ->assertOk();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $paymentSumQueries = array_filter($queries, fn (array $q): bool => str_contains(strtolower($q['query']), 'sum('));
    expect(count($paymentSumQueries))->toBe(0)
        ->and(count($listRes->json('data')))->toBe(6);
});

test('system settings enforce allowlist, bounds validation, and before/after audit snapshots', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('email', 'admin@library.local')->firstOrFail();

    // Unknown setting key rejected
    $this->actingAs($admin, 'sanctum')
        ->putJson('/api/v1/settings', [
            'settings' => [
                ['setting_key' => 'arbitrary_injected_key', 'value' => 'evil'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['settings.0.setting_key']);

    // Out-of-bounds value rejected
    $this->actingAs($admin, 'sanctum')
        ->putJson('/api/v1/settings', [
            'settings' => [
                ['setting_key' => 'max_active_loans', 'value' => -3],
                ['setting_key' => 'daily_fine_rate', 'value' => -10],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['settings.0.value', 'settings.1.value']);

    // Valid update persists and logs before/after diff
    $this->actingAs($admin, 'sanctum')
        ->putJson('/api/v1/settings', [
            'settings' => [
                ['setting_key' => 'max_active_loans', 'value' => 5],
            ],
        ])
        ->assertOk();

    $audit = AuditLog::where('action', 'system_settings.updated')->latest('id')->firstOrFail();
    expect($audit->before_data['max_active_loans'] ?? null)->toBe(3)
        ->and($audit->after_data['max_active_loans'] ?? null)->toBe(5);
});

test('reports validate type and date range, stream sanitized CSV exports, and log audit events', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = Member::with('user')->firstOrFail();
    $copy = BookCopy::with('book')->firstOrFail();

    // Inject formula-like book title to verify CSV sanitization
    $copy->book->update(['title' => '=SUM(A1:A2) Clean Code']);
    app(CirculationService::class)->checkout($member, $copy, $staff);

    // Unknown report type returns 404
    $this->actingAs($staff, 'sanctum')
        ->getJson('/api/v1/reports/nonexistent')
        ->assertNotFound();

    // Invalid date range returns 422
    $this->actingAs($staff, 'sanctum')
        ->getJson('/api/v1/reports/circulation?from=2026-11-25&to=2026-11-20')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['to']);

    // Member cannot access reports or exports
    $this->actingAs($member->user, 'sanctum')
        ->getJson('/api/v1/reports/circulation')
        ->assertForbidden();

    $this->actingAs($member->user, 'sanctum')
        ->get('/api/v1/reports/circulation/export')
        ->assertForbidden();

    // Valid paginated report response
    $today = now()->toDateString();
    $this->actingAs($staff, 'sanctum')
        ->getJson("/api/v1/reports/circulation?from={$today}&to={$today}")
        ->assertOk()
        ->assertJsonStructure(['data', 'links', 'meta']);

    // CSV export streams sanitized rows and records audit event
    $export = $this->actingAs($staff, 'sanctum')
        ->get("/api/v1/reports/circulation/export?from={$today}&to={$today}");

    $export->assertOk();
    $csv = $export->streamedContent();
    expect($csv)->toContain('Borrowing ID')
        ->and($csv)->toContain("'=SUM(A1:A2) Clean Code");

    expect(AuditLog::where('action', 'report.exported')->exists())->toBeTrue();
});

test('member open borrowings filter includes both active and overdue loans and audit logs support filters', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = Member::with('user')->firstOrFail();
    $copies = BookCopy::take(3)->get();

    $activeLoan = app(CirculationService::class)->checkout($member, $copies[0], $staff);
    $overdueLoan = app(CirculationService::class)->checkout($member, $copies[1], $staff);
    $overdueLoan->update([
        'due_date' => now()->subDays(2),
        'status' => BorrowingStatus::Overdue,
    ]);
    $returnedLoan = app(CirculationService::class)->checkout($member, $copies[2], $staff);
    app(CirculationService::class)->returnCopy($returnedLoan, $staff, CopyCondition::Good);

    $openRes = $this->actingAs($member->user, 'sanctum')
        ->getJson('/api/v1/borrowings?status=open')
        ->assertOk();

    $returnedIds = collect($openRes->json('data'))->pluck('id')->all();
    expect($returnedIds)->toContain($activeLoan->id)
        ->and($returnedIds)->toContain($overdueLoan->id)
        ->and($returnedIds)->not->toContain($returnedLoan->id);

    // Audit log filter + pagination meta
    $auditRes = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/audit-logs?action=borrowing.checked_out&per_page=10')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'total']]);

    expect(count($auditRes->json('data')))->toBeGreaterThanOrEqual(3);
});

test('scheduled circulation command marks overdue loans and expires uncollected pickup holds', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = Member::with('user')->firstOrFail();
    $books = Book::with('copies')->take(2)->get();

    $loan = app(CirculationService::class)->checkout($member, $books[0]->copies->firstOrFail(), $staff);
    $loan->update(['due_date' => now()->subHour()]);

    $reservation = app(ReservationService::class)->placeReservation($member, $books[1], $member->user);
    expect($reservation->status)->toBe(ReservationStatus::ReadyForPickup);
    $heldCopyId = $reservation->fulfilled_copy_id;
    $reservation->update(['expires_at' => now()->subMinute()]);

    $this->artisan('library:process-circulation')->assertSuccessful();

    expect($loan->fresh()->status)->toBe(BorrowingStatus::Overdue)
        ->and($reservation->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and(BookCopy::findOrFail($heldCopyId)->status)->toBe(CopyStatus::Available);
});
