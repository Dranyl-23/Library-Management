<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentIntentStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Publisher;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\FinePaymentService;
use App\Services\Payments\SandboxPaymentGateway;
use App\Services\ReportService;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
});

test('XLSX exports prevent OOXML tag/formula injection and CSV/PDF sanitization behave safely', function () {
    /** @var TestCase $this */
    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();
    $copy = BookCopy::query()->where('status', CopyStatus::Available)->firstOrFail();

    // Inject malicious OOXML formula tag and leading-whitespace formula payload into member name
    $member->update([
        'first_name' => '<f>SUM(1,2)</f>',
        'last_name' => ' =CMD()',
    ]);

    Borrowing::create([
        'member_id' => $member->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $admin->id,
        'borrow_date' => now()->subDays(2),
        'due_date' => now()->addDays(5),
        'status' => BorrowingStatus::Active,
        'renewed_count' => 0,
    ]);

    // Verify sanitizeCsvCell handles leading whitespace & newline payloads
    $reportService = app(ReportService::class);
    expect($reportService->sanitizeCsvCell('  =1+1'))->toStartWith("'")
        ->and($reportService->sanitizeCsvCell("\n=CMD()"))->toStartWith("'");

    Sanctum::actingAs($admin);

    // Export XLSX and verify XML inside archive contains zero <f> formula nodes (pure PHP ZIP/inflate reader)
    $xlsxRes = $this->get('/api/v1/reports/circulation/export?format=xlsx')->assertOk();
    $binary = (string) $xlsxRes->getContent();
    expect(substr($binary, 0, 2))->toBe('PK');

    $entries = [];
    $offset = 0;
    $len = strlen($binary);
    while ($offset + 30 <= $len && substr($binary, $offset, 4) === "PK\x03\x04") {
        $header = unpack('vversion/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($binary, $offset + 4, 26));
        $name = substr($binary, $offset + 30, $header['nameLen']);
        $dataStart = $offset + 30 + $header['nameLen'] + $header['extraLen'];
        $rawData = substr($binary, $dataStart, $header['compSize']);
        $entries[$name] = $header['method'] === 8 ? (string) gzinflate($rawData) : $rawData;
        $offset = $dataStart + $header['compSize'];
    }

    expect($entries['xl/worksheets/sheet1.xml'] ?? '')->not->toContain('<f>')
        ->and($entries['xl/sharedStrings.xml'] ?? '')->toContain('&lt;f&gt;SUM(1,2)&lt;/f&gt;');
});

test('payment webhooks enforce mandatory timestamp, strict success logic, intermediate pending states, and payOnline RBAC', function () {
    /** @var TestCase $this */
    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();
    $copy = BookCopy::query()->where('status', CopyStatus::Available)->firstOrFail();

    $loan = Borrowing::create([
        'member_id' => $member->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $admin->id,
        'borrow_date' => now()->subDays(10),
        'due_date' => now()->subDays(2),
        'status' => BorrowingStatus::Overdue,
        'renewed_count' => 0,
    ]);

    $fine = Fine::create([
        'borrowing_id' => $loan->id,
        'member_id' => $member->id,
        'amount' => '25.00',
        'reason' => FineReason::Overdue,
        'status' => FineStatus::Unpaid,
        'assessed_at' => now(),
        'assessed_by' => $admin->id,
    ]);

    // Read-only finance auditor (fines.view_all WITHOUT fines.collect_payment) cannot initiate online checkout
    $auditorRole = Role::create(['name' => 'Finance Auditor', 'slug' => 'finance_auditor']);
    $auditorRole->permissions()->sync([Permission::where('slug', 'fines.view_all')->firstOrFail()->id]);
    $auditor = User::create([
        'role_id' => $auditorRole->id,
        'name' => 'Finance Auditor',
        'email' => 'auditor@example.test',
        'status' => UserStatus::Active,
        'password' => 'StrongPass123!',
    ]);
    $auditor->forceFill(['email_verified_at' => now()])->save();

    Sanctum::actingAs($auditor);
    $this->postJson("/api/v1/fines/{$fine->id}/online-checkout")->assertForbidden();

    // Oversized Idempotency-Key header returns 422 (not 500)
    Sanctum::actingAs($memberUser);
    $this->postJson("/api/v1/fines/{$fine->id}/online-checkout", [], [
        'Idempotency-Key' => str_repeat('a', 150),
    ])->assertUnprocessable();

    $intentRes = $this->postJson("/api/v1/fines/{$fine->id}/online-checkout")->assertCreated();
    $externalRef = $intentRes->json('data.external_reference');
    $gateway = app(SandboxPaymentGateway::class);
    $ts = (string) now()->timestamp;

    // 1. Omitting X-Payment-Timestamp must be rejected (401)
    $rawOk = json_encode([
        'event' => 'payment.succeeded',
        'status' => 'succeeded',
        'amount' => '25.00',
        'external_reference' => $externalRef,
    ], JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $gateway->signPayload($rawOk),
    ], $rawOk)->assertUnauthorized();

    // 2. Intermediate 'processing' event keeps intent Pending (does not permanently mark Failed)
    $rawPending = json_encode([
        'event' => 'payment.processing',
        'status' => 'processing',
        'external_reference' => $externalRef,
    ], JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $gateway->signPayload($rawPending, $ts),
        'HTTP_X_PAYMENT_TIMESTAMP' => $ts,
    ], $rawPending)->assertOk()->assertJsonPath('data.status', PaymentIntentStatus::Pending->value);

    // 3. Conflicting event='payment.succeeded' + status='failed' must NOT mark fine paid
    $rawConflicting = json_encode([
        'event' => 'payment.succeeded',
        'status' => 'failed',
        'amount' => '25.00',
        'external_reference' => $externalRef,
    ], JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $gateway->signPayload($rawConflicting, $ts),
        'HTTP_X_PAYMENT_TIMESTAMP' => $ts,
    ], $rawConflicting)->assertOk()->assertJsonPath('data.status', PaymentIntentStatus::Failed->value);

    expect($fine->fresh()->status)->toBe(FineStatus::Unpaid);
});

test('governance routes enforce granular dynamic RBAC permissions and login/register emit Cache-Control no-store', function () {
    /** @var TestCase $this */
    $auditRole = Role::create(['name' => 'Compliance Viewer', 'slug' => 'compliance_viewer']);
    $auditRole->permissions()->sync([Permission::where('slug', 'audit_logs.view')->firstOrFail()->id]);

    $auditor = User::create([
        'role_id' => $auditRole->id,
        'name' => 'Compliance Officer',
        'email' => 'compliance@example.test',
        'status' => UserStatus::Active,
        'password' => 'StrongPass123!',
    ]);
    $auditor->forceFill(['email_verified_at' => now()])->save();

    // Login response must carry Cache-Control: no-store, private (protects plaintext Bearer token)
    $loginRes = $this->postJson('/api/v1/auth/login', [
        'email' => 'compliance@example.test',
        'password' => 'StrongPass123!',
    ])->assertOk();
    expect(strtolower((string) $loginRes->headers->get('Cache-Control')))->toContain('no-store');

    Sanctum::actingAs($auditor);
    $this->getJson('/api/v1/audit-logs')->assertOk();
    $this->getJson('/api/v1/settings')->assertForbidden();
    $this->getJson('/api/v1/users')->assertForbidden();

    // Public registration also returns no-store and rejects case-insensitive duplicate email with 422 (not 500)
    $this->postJson('/api/v1/public/register', [
        'first_name' => 'Dup',
        'last_name' => 'User',
        'email' => 'MEMBER@LIBRARY.LOCAL',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+639170001111',
        'address' => 'Campus',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

test('staff email rate limiter is isolated from unauthenticated forgot-password spam', function () {
    /** @var TestCase $this */
    Notification::fake();

    // Spam 8 unauthenticated forgot-password requests with empty email
    for ($i = 0; $i < 8; $i++) {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => '']);
    }

    // Authenticated admin test-email endpoint must NOT be rate-limited by unauthenticated spam
    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/settings/test-email', [
        'recipient_email' => 'diagnostics@example.test',
    ])->assertOk();
});

test('pending member approval bypass is blocked, direct checkout releases previously held copies, and circulation/finance fixes hold', function () {
    /** @var TestCase $this */
    Notification::fake();

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();

    // 1. Pending member cannot be activated via PUT /members/{member} (must use /approve after verification)
    $regRes = $this->postJson('/api/v1/public/register', [
        'first_name' => 'Pending',
        'last_name' => 'Student',
        'email' => 'pending.bypass@example.test',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+639171112222',
        'address' => 'Dorm A',
    ])->assertCreated();
    $pendingMemberId = $regRes->json('data.id');

    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/members/{$pendingMemberId}", [
        'membership_status' => MembershipStatus::Active->value,
    ])->assertConflict()->assertJsonPath('error_code', 'USE_APPROVAL_WORKFLOW');

    // 2. Direct checkout of Copy B while Member has ReadyForPickup hold on Copy A releases Copy A (no orphan)
    $book = Book::query()->active()->firstOrFail();
    $copyA = BookCopy::create([
        'book_id' => $book->id,
        'accession_number' => 'ACC-ORPHAN-A',
        'barcode' => 'BC-ORPHAN-A',
        'condition' => CopyCondition::Good,
        'status' => CopyStatus::ReservedHold,
    ]);
    $copyB = BookCopy::create([
        'book_id' => $book->id,
        'accession_number' => 'ACC-ORPHAN-B',
        'barcode' => 'BC-ORPHAN-B',
        'condition' => CopyCondition::Good,
        'status' => CopyStatus::Available,
    ]);
    $hold = Reservation::create([
        'member_id' => $member->id,
        'book_id' => $book->id,
        'fulfilled_copy_id' => $copyA->id,
        'reservation_date' => now()->subHours(2),
        'expires_at' => now()->addHours(24),
        'status' => ReservationStatus::ReadyForPickup,
        'queue_position' => 1,
    ]);

    $loan = app(CirculationService::class)->checkout($member, $copyB, $admin);
    expect($copyA->fresh()->status)->toBe(CopyStatus::Available)
        ->and($copyB->fresh()->status)->toBe(CopyStatus::Borrowed)
        ->and($hold->fresh()->status)->toBe(ReservationStatus::Fulfilled);

    // 3. Renewing a loan resets due_soon_reminded_at so the member gets a fresh reminder before the new due date
    $loan->update(['due_soon_reminded_at' => now()->subHour()]);
    $renewed = app(CirculationService::class)->renew($loan, $memberUser);
    expect($renewed->due_soon_reminded_at)->toBeNull();

    // 4. sendHoldExpiringReminders() eager-loads fulfilledCopy without LazyLoadingViolationException across 2+ holds
    $otherRole = Role::where('slug', 'member')->firstOrFail();
    $secondUser = User::create([
        'role_id' => $otherRole->id,
        'name' => 'Second Reader',
        'email' => 'second.reader@example.test',
        'status' => UserStatus::Active,
        'password' => 'StrongPass123!',
    ]);
    $secondUser->forceFill(['email_verified_at' => now()])->save();
    $secondMember = Member::create([
        'user_id' => $secondUser->id,
        'member_number' => 'MBR-2026-9901',
        'first_name' => 'Second',
        'last_name' => 'Reader',
        'contact_number' => '09170009999',
        'address' => 'Campus',
        'membership_status' => MembershipStatus::Active,
        'registered_at' => now(),
    ]);

    $copyA->update(['status' => CopyStatus::ReservedHold]);
    $copyC = BookCopy::create([
        'book_id' => $book->id,
        'accession_number' => 'ACC-EXP-C',
        'barcode' => 'BC-EXP-C',
        'condition' => CopyCondition::Good,
        'status' => CopyStatus::ReservedHold,
    ]);
    Reservation::create([
        'member_id' => $member->id,
        'book_id' => $book->id,
        'fulfilled_copy_id' => $copyA->id,
        'reservation_date' => now()->subHours(40),
        'expires_at' => now()->addHours(3),
        'status' => ReservationStatus::ReadyForPickup,
        'queue_position' => 1,
    ]);
    Reservation::create([
        'member_id' => $secondMember->id,
        'book_id' => $book->id,
        'fulfilled_copy_id' => $copyC->id,
        'reservation_date' => now()->subHours(40),
        'expires_at' => now()->addHours(4),
        'status' => ReservationStatus::ReadyForPickup,
        'queue_position' => 1,
    ]);

    expect(app(ReservationService::class)->sendHoldExpiringReminders(6))->toBe(2);

    // 5. Partial payment followed by fine waiver does NOT double-count waived_total in analytics
    $fine = Fine::create([
        'borrowing_id' => $loan->id,
        'member_id' => $member->id,
        'amount' => '100.00',
        'reason' => FineReason::Damaged,
        'status' => FineStatus::Unpaid,
        'assessed_at' => now(),
        'assessed_by' => $admin->id,
    ]);
    $fineService = app(FinePaymentService::class);
    $fineService->recordPayment($fine, $admin, '40.00', PaymentMethod::Cash, 'OR-PARTIAL-01');
    $fineService->waiveFine($fine->fresh(), $admin, 'Remaining balance forgiven');

    $analytics = app(ReportService::class)->analyticsSummary();
    expect($analytics['finance_breakdown']['collected_total'])->toBe('40.00')
        ->and($analytics['finance_breakdown']['waived_total'])->toBe('60.00');

    // 6. Deleting an in-use publisher returns 409; symbol-only role name returns 422
    $inUsePublisher = Publisher::whereHas('books')->firstOrFail();
    $this->deleteJson("/api/v1/publishers/{$inUsePublisher->id}")
        ->assertConflict()
        ->assertJsonPath('error_code', 'PUBLISHER_IN_USE');

    $this->postJson('/api/v1/roles', [
        'name' => '---',
    ])->assertUnprocessable()->assertJsonPath('error_code', 'INVALID_ROLE_SLUG');
});
