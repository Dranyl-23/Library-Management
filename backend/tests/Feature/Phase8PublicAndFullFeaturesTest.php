<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentIntentStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\DueSoonReminderNotification;
use App\Notifications\MembershipApprovedNotification;
use App\Notifications\MembershipRejectedNotification;
use App\Notifications\PurchaseRequestStatusNotification;
use App\Notifications\ReservationHoldExpiringNotification;
use App\Notifications\VerifyEmailNotification;
use App\Services\Payments\SandboxPaymentGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
});

test('public OPAC endpoints serve active catalog and policies without auth while protecting archived books and internal fields', function () {
    /** @var TestCase $this */
    $activeBook = Book::query()->active()->firstOrFail();
    $copy = $activeBook->copies()->firstOrFail();
    $copy->update(['notes' => 'CONFIDENTIAL STAFF NOTE']);

    $archivedBook = Book::factory()->create(['archived_at' => now()]);

    // Guests can list active books and policies without bearer token
    $listRes = $this->getJson('/api/v1/public/books');
    $listRes->assertOk()
        ->assertJsonMissing(['id' => $archivedBook->id])
        ->assertJsonFragment(['id' => $activeBook->id]);

    // Archived book returns 404 publicly
    $this->getJson("/api/v1/public/books/{$archivedBook->id}")->assertNotFound();

    // Active book detail omits internal copy notes, barcodes, and accession numbers
    $detailRes = $this->getJson("/api/v1/public/books/{$activeBook->id}");
    $detailRes->assertOk()
        ->assertJsonPath('data.id', $activeBook->id)
        ->assertJsonMissing(['notes' => 'CONFIDENTIAL STAFF NOTE'])
        ->assertJsonMissing(['barcode' => $copy->barcode])
        ->assertJsonMissing(['accession_number' => $copy->accession_number]);

    // Public reference endpoints & policies
    $this->getJson('/api/v1/public/categories')->assertOk();
    $this->getJson('/api/v1/public/authors')->assertOk();
    $this->getJson('/api/v1/public/publishers')->assertOk();
    $this->getJson('/api/v1/public/policies')
        ->assertOk()
        ->assertJsonPath('data.policies.currency_code', 'PHP')
        ->assertJsonPath('data.policies.currency_symbol', '₱')
        ->assertJsonStructure(['data' => ['policies', 'library', 'stats']]);
});

test('catalog enforces archived privacy for members, supports restore, and validates cover image uploads', function () {
    /** @var TestCase $this */
    $publicDisk = Storage::fake('public');

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $member = User::where('email', 'member@library.local')->firstOrFail();
    $book = Book::query()->active()->firstOrFail();
    $copy = $book->copies()->firstOrFail();
    $copy->update(['notes' => 'INTERNAL SHELF NOTE']);

    // Member cannot see internal copy notes
    Sanctum::actingAs($member);
    $memberShow = $this->getJson("/api/v1/books/{$book->id}")->assertOk();
    expect($memberShow->json('data.copies.0'))->not->toHaveKey('notes');

    // Admin uploads a valid cover image and rejects non-image uploads
    Sanctum::actingAs($admin);
    $this->post("/api/v1/books/{$book->id}/cover", [
        'cover' => UploadedFile::fake()->create('malicious.php', 10, 'application/x-php'),
    ], ['Accept' => 'application/json'])->assertUnprocessable();

    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

    $uploadRes = $this->post("/api/v1/books/{$book->id}/cover", [
        'cover' => UploadedFile::fake()->createWithContent('cover.png', $tinyPng),
    ], ['Accept' => 'application/json'])->assertOk();

    $book->refresh();
    expect($book->cover_image_path)->not->toBeNull();
    $publicDisk->assertExists($book->cover_image_path);
    expect($uploadRes->json('data.cover_image_url'))->toContain("/api/v1/public/books/{$book->id}/cover");

    // Public cover endpoint serves image while active
    $this->get("/api/v1/public/books/{$book->id}/cover")->assertOk();

    // Archive book -> non-staff gets 404, public cover gets 404, admin can restore
    $this->patchJson("/api/v1/books/{$book->id}/archive")->assertOk();
    $this->get("/api/v1/public/books/{$book->id}/cover")->assertNotFound();

    Sanctum::actingAs($member);
    $this->getJson("/api/v1/books/{$book->id}")->assertNotFound();

    Sanctum::actingAs($admin);
    $this->patchJson("/api/v1/books/{$book->id}/restore")->assertOk();
    expect($book->fresh()->archived_at)->toBeNull();
    expect($copy->fresh()->status)->toBe(CopyStatus::Available);

    // Delete cover image
    $oldPath = $book->cover_image_path;
    $this->deleteJson("/api/v1/books/{$book->id}/cover")->assertOk();
    expect($book->fresh()->cover_image_path)->toBeNull();
    $publicDisk->assertMissing($oldPath);
});

test('member self-registration requires email verification and librarian approval before login', function () {
    /** @var TestCase $this */
    Notification::fake();

    // 1. Public self-registration creates pending user + pending member
    $regRes = $this->postJson('/api/v1/public/register', [
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'email' => 'maria.santos@example.com',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+63 917 555 0101',
        'address' => 'Quezon City, Philippines',
        'course' => 'BS Computer Science',
        'year_level' => '2nd Year',
    ])->assertCreated();

    $applicantUser = User::where('email', 'maria.santos@example.com')->firstOrFail();
    $applicantMember = $applicantUser->member()->firstOrFail();

    expect($applicantUser->status)->toBe(UserStatus::Pending)
        ->and($applicantUser->email_verified_at)->toBeNull()
        ->and($applicantMember->membership_status)->toBe(MembershipStatus::Pending);

    Notification::assertSentTo($applicantUser, VerifyEmailNotification::class);

    // 2. Login blocked with EMAIL_UNVERIFIED
    $this->postJson('/api/v1/auth/login', [
        'email' => 'maria.santos@example.com',
        'password' => 'StrongPass123!',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'EMAIL_UNVERIFIED');

    // 3. Anti-enumeration resend works cleanly
    $this->postJson('/api/v1/auth/email/resend', ['email' => 'nonexistent@example.com'])->assertOk();
    $this->postJson('/api/v1/auth/email/resend', ['email' => 'maria.santos@example.com'])->assertOk();

    // 4. Tampered verification URL rejected; valid signed URL verifies email
    $this->getJson("/api/v1/auth/email/verify/{$applicantUser->id}/badhash?expires=9999999999&signature=invalid")
        ->assertForbidden();

    $signedPath = URL::temporarySignedRoute(
        name: 'api.v1.auth.email.verify',
        expiration: now()->addHours(24),
        parameters: [
            'id' => $applicantUser->id,
            'hash' => sha1($applicantUser->email),
        ],
        absolute: false,
    );

    $this->getJson($signedPath)->assertOk()->assertJsonPath('data.email_verified', true);
    expect($applicantUser->fresh()->email_verified_at)->not->toBeNull();

    // 5. Login still blocked with ACCOUNT_PENDING_APPROVAL until librarian approves
    $this->postJson('/api/v1/auth/login', [
        'email' => 'maria.santos@example.com',
        'password' => 'StrongPass123!',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'ACCOUNT_PENDING_APPROVAL');

    // 6. Librarian approves member -> account activates & login succeeds
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    Sanctum::actingAs($librarian);

    $this->postJson("/api/v1/members/{$applicantMember->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.membership_status', 'active');

    Notification::assertSentTo($applicantUser, MembershipApprovedNotification::class);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'maria.santos@example.com',
        'password' => 'StrongPass123!',
    ])->assertOk()
        ->assertJsonPath('data.user.email', 'maria.santos@example.com');

    // 7. Reject workflow & member summary anti-IDOR check
    $this->postJson('/api/v1/public/register', [
        'first_name' => 'Rejected',
        'last_name' => 'Applicant',
        'email' => 'rejected@example.com',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+63 917 555 0102',
        'address' => 'Manila',
    ])->assertCreated();

    $rejectedUser = User::where('email', 'rejected@example.com')->firstOrFail();
    $rejectedMember = $rejectedUser->member()->firstOrFail();

    Sanctum::actingAs($librarian);
    $this->postJson("/api/v1/members/{$rejectedMember->id}/reject", ['reason' => 'Incomplete student verification'])
        ->assertOk()
        ->assertJsonPath('data.membership_status', 'rejected');

    Notification::assertSentTo($rejectedUser, MembershipRejectedNotification::class);

    $this->getJson("/api/v1/members/{$applicantMember->id}/summary")
        ->assertOk()
        ->assertJsonStructure(['data' => ['member', 'active_borrowings', 'recent_borrowings', 'reservations', 'fines', 'unpaid_fines_total']]);

    // Another member cannot access applicant's summary
    $otherMember = User::where('email', 'member@library.local')->firstOrFail();
    Sanctum::actingAs($otherMember);
    $this->getJson("/api/v1/members/{$applicantMember->id}/summary")->assertForbidden();
});

test('online payment gateway enforces HMAC signature verification, idempotency, and serves PDF payment receipts', function () {
    /** @var TestCase $this */
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();
    $otherMemberUser = User::factory()->member()->create();
    Member::factory()->create(['user_id' => $otherMemberUser->id]);

    $copy = BookCopy::query()->where('status', CopyStatus::Available)->firstOrFail();
    $borrowing = Borrowing::create([
        'member_id' => $member->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $librarian->id,
        'borrow_date' => now()->subDays(12),
        'due_date' => now()->subDays(5),
        'status' => BorrowingStatus::Overdue,
        'renewed_count' => 0,
    ]);

    $fine = Fine::create([
        'borrowing_id' => $borrowing->id,
        'member_id' => $member->id,
        'amount' => '50.00',
        'reason' => FineReason::Overdue,
        'status' => FineStatus::Unpaid,
        'assessed_at' => now(),
        'assessed_by' => $librarian->id,
    ]);

    // Member initiates online checkout (server computes remaining balance)
    Sanctum::actingAs($memberUser);
    $checkoutRes = $this->postJson("/api/v1/fines/{$fine->id}/online-checkout", [
        'idempotency_key' => 'idem-test-001',
    ])->assertCreated();

    $intentId = $checkoutRes->json('data.id');
    $externalRef = $checkoutRes->json('data.external_reference');
    expect($checkoutRes->json('data.amount'))->toBe('50.00');

    // Duplicate idempotency key returns same intent
    $dupRes = $this->postJson("/api/v1/fines/{$fine->id}/online-checkout", [
        'idempotency_key' => 'idem-test-001',
    ])->assertCreated();
    expect($dupRes->json('data.id'))->toBe($intentId);

    // Webhook rejects tampered signature (401)
    $rawPayload = json_encode([
        'event' => 'payment.succeeded',
        'status' => 'succeeded',
        'external_reference' => $externalRef,
        'provider_reference' => 'SBX-WEBHOOK-001',
    ], JSON_THROW_ON_ERROR);

    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => 'tampered-signature',
    ], $rawPayload)->assertUnauthorized();

    // Valid timestamped HMAC-SHA256 webhook settles fine atomically
    $webhookTs = (string) now()->timestamp;
    $validSig = app(SandboxPaymentGateway::class)->signPayload($rawPayload, $webhookTs);
    $webhookRes = $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $validSig,
        'HTTP_X_PAYMENT_TIMESTAMP' => $webhookTs,
    ], $rawPayload);

    $webhookRes->assertOk()->assertJsonPath('data.status', PaymentIntentStatus::Completed->value);
    expect($fine->fresh()->status)->toBe(FineStatus::Paid);
    expect(Payment::where('fine_id', $fine->id)->count())->toBe(1);

    // Replaying identical webhook is idempotent (still only 1 payment)
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $validSig,
        'HTTP_X_PAYMENT_TIMESTAMP' => $webhookTs,
    ], $rawPayload)->assertOk();
    expect(Payment::where('fine_id', $fine->id)->count())->toBe(1);

    // PDF Receipt accessible by owning member and staff, blocked for other member
    $payment = Payment::where('fine_id', $fine->id)->firstOrFail();
    $pdfRes = $this->get("/api/v1/payments/{$payment->id}/receipt")->assertOk();
    expect($pdfRes->headers->get('Content-Type'))->toContain('application/pdf')
        ->and(substr((string) $pdfRes->getContent(), 0, 5))->toBe('%PDF-');

    Sanctum::actingAs($otherMemberUser);
    $this->get("/api/v1/payments/{$payment->id}/receipt")->assertForbidden();
});

test('admin can edit role permissions, create custom roles, and cannot remove protected admin permissions', function () {
    /** @var TestCase $this */
    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $librarianRole = Role::where('slug', 'librarian')->firstOrFail();

    Sanctum::actingAs($librarian);
    $this->getJson('/api/v1/permissions')->assertForbidden();

    Sanctum::actingAs($admin);
    $permsRes = $this->getJson('/api/v1/permissions')->assertOk();
    expect(count($permsRes->json('data')))->toBe(31);

    // Admin cannot strip protected governance permissions from admin role
    $catalogViewId = Permission::where('slug', 'catalog.view')->firstOrFail()->id;
    $this->putJson("/api/v1/roles/{$adminRole->id}/permissions", [
        'permission_ids' => [$catalogViewId],
    ])->assertUnprocessable()
        ->assertJsonPath('error_code', 'PROTECTED_ADMIN_PERMISSIONS');

    // Admin can update librarian role permissions
    $updatedIds = $librarianRole->permissions()->pluck('permissions.id')->all();
    $this->putJson("/api/v1/roles/{$librarianRole->id}/permissions", [
        'permission_ids' => $updatedIds,
    ])->assertOk();

    // Admin can create a custom role
    $this->postJson('/api/v1/roles', [
        'name' => 'Catalog Assistant',
        'description' => 'Assists with cataloging and inventory tagging.',
        'permission_ids' => [$catalogViewId],
    ])->assertCreated()
        ->assertJsonPath('data.slug', 'catalog_assistant');
});

test('reports provide analytics, XLSX and PDF exports, accruing fine estimates, and deduplicated proactive reminders', function () {
    /** @var TestCase $this */
    Notification::fake();

    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();
    $copies = BookCopy::query()->where('status', CopyStatus::Available)->take(2)->get();

    // Past-due open loan (for estimated_overdue_fine)
    $overdueLoan = Borrowing::create([
        'member_id' => $member->id,
        'copy_id' => $copies[0]->id,
        'borrowed_by' => $librarian->id,
        'borrow_date' => now()->subDays(10),
        'due_date' => now()->subDays(3),
        'status' => BorrowingStatus::Overdue,
        'renewed_count' => 0,
    ]);
    $copies[0]->update(['status' => CopyStatus::Borrowed]);

    // Loan due in 12 hours (for due-soon proactive reminder)
    $dueSoonLoan = Borrowing::create([
        'member_id' => $member->id,
        'copy_id' => $copies[1]->id,
        'borrowed_by' => $librarian->id,
        'borrow_date' => now()->subDays(6),
        'due_date' => now()->addHours(12),
        'status' => BorrowingStatus::Active,
        'renewed_count' => 0,
    ]);
    $copies[1]->update(['status' => CopyStatus::Borrowed]);

    // Ready-for-pickup hold expiring in 6 hours
    $book = Book::query()->active()->firstOrFail();
    Reservation::create([
        'member_id' => $member->id,
        'book_id' => $book->id,
        'reservation_date' => now()->subDay(),
        'expires_at' => now()->addHours(6),
        'status' => ReservationStatus::ReadyForPickup,
        'queue_position' => 1,
    ]);

    Sanctum::actingAs($librarian);

    // Live estimated_overdue_fine on open overdue loan (3 days * 10.00 = 30.00)
    $this->getJson("/api/v1/borrowings/{$overdueLoan->id}")
        ->assertOk()
        ->assertJsonPath('data.estimated_overdue_fine', '30.00');

    // Non-overdue loan has 0.00 estimate
    $this->getJson("/api/v1/borrowings/{$dueSoonLoan->id}")
        ->assertOk()
        ->assertJsonPath('data.estimated_overdue_fine', '0.00');

    // Analytics summary
    $this->getJson('/api/v1/reports/analytics')
        ->assertOk()
        ->assertJsonStructure(['data' => ['monthly_trends', 'top_borrowed_books', 'inventory_by_status', 'books_by_category', 'finance_breakdown']]);

    // XLSX export returns valid OpenXML ZIP (starts with PK)
    $xlsxRes = $this->get('/api/v1/reports/circulation/export?format=xlsx')->assertOk();
    expect($xlsxRes->headers->get('Content-Type'))->toContain('spreadsheetml.sheet')
        ->and(substr((string) $xlsxRes->getContent(), 0, 2))->toBe('PK');

    // PDF export returns valid PDF
    $pdfRes = $this->get('/api/v1/reports/circulation/export?format=pdf')->assertOk();
    expect($pdfRes->headers->get('Content-Type'))->toContain('application/pdf')
        ->and(substr((string) $pdfRes->getContent(), 0, 5))->toBe('%PDF-');

    // Proactive reminders run once and are deduplicated on second run
    Artisan::call('library:process-circulation');
    Notification::assertSentToTimes($memberUser, DueSoonReminderNotification::class, 1);
    Notification::assertSentToTimes($memberUser, ReservationHoldExpiringNotification::class, 1);

    Artisan::call('library:process-circulation');
    Notification::assertSentToTimes($memberUser, DueSoonReminderNotification::class, 1);
    Notification::assertSentToTimes($memberUser, ReservationHoldExpiringNotification::class, 1);
});

test('purchase requests workflow supports member submission, staff review, and automatic catalog book creation', function () {
    /** @var TestCase $this */
    Notification::fake();

    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $category = Category::firstOrFail();

    // Member submits purchase request
    Sanctum::actingAs($memberUser);
    $createRes = $this->postJson('/api/v1/purchase-requests', [
        'title' => 'Designing Data-Intensive Applications',
        'author' => 'Martin Kleppmann',
        'isbn' => '978-1449373320',
        'publisher' => "O'Reilly Media",
        'publication_year' => 2017,
        'justification' => 'Core reference for distributed systems course.',
    ])->assertCreated();

    $reqId = $createRes->json('data.id');
    expect($createRes->json('data.isbn'))->toBe('9781449373320');

    // Member cannot approve their own request
    $this->postJson("/api/v1/purchase-requests/{$reqId}/approve")->assertForbidden();

    // Librarian approves -> orders -> receives with auto-catalog creation
    Sanctum::actingAs($librarian);
    $this->postJson("/api/v1/purchase-requests/{$reqId}/approve", ['review_notes' => 'Approved for Q4 budget'])
        ->assertOk()
        ->assertJsonPath('data.status', PurchaseRequestStatus::Approved->value);

    $this->postJson("/api/v1/purchase-requests/{$reqId}/order", ['estimated_price' => 2450.00])
        ->assertOk()
        ->assertJsonPath('data.status', PurchaseRequestStatus::Ordered->value);

    $receiveRes = $this->postJson("/api/v1/purchase-requests/{$reqId}/receive", [
        'review_notes' => 'Arrived and cataloged.',
        'create_catalog_book' => true,
        'category_id' => $category->id,
    ])->assertOk()
        ->assertJsonPath('data.status', PurchaseRequestStatus::Received->value);

    $createdBookId = $receiveRes->json('data.created_book_id');
    expect($createdBookId)->not->toBeNull();
    expect(Book::find($createdBookId)?->title)->toBe('Designing Data-Intensive Applications');

    Notification::assertSentTo($memberUser, PurchaseRequestStatusNotification::class);
});

test('library:create-admin command creates an admin and admin can provision librarian and member accounts via users API', function () {
    /** @var TestCase $this */
    $exitCode = Artisan::call('library:create-admin', [
        '--name' => 'Custom Head Admin',
        '--email' => 'owner@myschool.edu',
        '--password' => 'OwnerPass123!',
    ]);

    expect($exitCode)->toBe(0);

    $owner = User::with('role')->where('email', 'owner@myschool.edu')->firstOrFail();
    expect($owner->isAdmin())->toBeTrue()
        ->and($owner->email_verified_at)->not->toBeNull();

    // Admin provisions a Librarian and a Member account via /api/v1/users
    Sanctum::actingAs($owner);
    $librarianRole = Role::where('slug', 'librarian')->firstOrFail();
    $memberRole = Role::where('slug', 'member')->firstOrFail();

    $this->postJson('/api/v1/users', [
        'name' => 'Desk Librarian',
        'email' => 'desk.librarian@myschool.edu',
        'role_id' => $librarianRole->id,
        'status' => 'active',
        'password' => 'LibPass123!',
    ])->assertCreated()
        ->assertJsonPath('data.role.slug', 'librarian');

    $memberRes = $this->postJson('/api/v1/users', [
        'name' => 'Ana Reyes',
        'email' => 'ana.reyes@myschool.edu',
        'role_id' => $memberRole->id,
        'status' => 'active',
        'password' => 'MemPass123!',
    ])->assertCreated()
        ->assertJsonPath('data.role.slug', 'member');

    // Member created via /users automatically receives a linked active Member profile
    expect($memberRes->json('data.member.member_number'))->not->toBeNull()
        ->and($memberRes->json('data.member.membership_status'))->toBe('active');
});
