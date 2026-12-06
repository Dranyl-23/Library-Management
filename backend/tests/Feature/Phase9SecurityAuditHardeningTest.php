<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentIntentStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Exceptions\DomainException;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Services\AuditLogService;
use App\Services\CatalogService;
use App\Services\CirculationService;
use App\Services\FinePaymentService;
use App\Services\InventoryService;
use App\Services\Payments\SandboxPaymentGateway;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
});

test('sandbox payment driver and simulator fail closed outside local/testing and enforce webhook amount, replay, and terminal guards', function () {
    /** @var TestCase $this */
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();
    $copies = BookCopy::query()->where('status', CopyStatus::Available)->take(2)->get();

    $loan1 = Borrowing::create([
        'member_id' => $member->id,
        'copy_id' => $copies[0]->id,
        'borrowed_by' => $librarian->id,
        'borrow_date' => now()->subDays(10),
        'due_date' => now()->subDays(3),
        'status' => BorrowingStatus::Overdue,
        'renewed_count' => 0,
    ]);
    $fine1 = Fine::create([
        'borrowing_id' => $loan1->id,
        'member_id' => $member->id,
        'amount' => '30.00',
        'reason' => FineReason::Overdue,
        'status' => FineStatus::Unpaid,
        'assessed_at' => now(),
        'assessed_by' => $librarian->id,
    ]);
    $fine2 = Fine::create([
        'borrowing_id' => $loan1->id,
        'member_id' => $member->id,
        'amount' => '45.00',
        'reason' => FineReason::Damaged,
        'status' => FineStatus::Unpaid,
        'assessed_at' => now(),
        'assessed_by' => $librarian->id,
    ]);

    Sanctum::actingAs($memberUser);

    // Same idempotency key across two distinct fines succeeds (composite unique key)
    $intent1 = $this->postJson("/api/v1/fines/{$fine1->id}/online-checkout", [
        'idempotency_key' => 'shared-key-001',
    ])->assertCreated();

    $intent2 = $this->postJson("/api/v1/fines/{$fine2->id}/online-checkout", [
        'idempotency_key' => 'shared-key-001',
    ])->assertCreated();

    expect($intent1->json('data.id'))->not->toBe($intent2->json('data.id'));

    // Re-initiating checkout on same fine without idempotency key reuses active Pending intent
    $reused = $this->postJson("/api/v1/fines/{$fine1->id}/online-checkout")->assertCreated();
    expect($reused->json('data.id'))->toBe($intent1->json('data.id'));

    // Simulator respects PAYMENT_SANDBOX_SIMULATOR=false
    config()->set('payments.drivers.sandbox.allow_simulator', false);
    $this->postJson('/api/v1/payments/sandbox/'.$intent1->json('data.id').'/complete')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'SANDBOX_SIMULATOR_DISABLED');
    config()->set('payments.drivers.sandbox.allow_simulator', true);

    // Stale X-Payment-Timestamp (> 5 min old) rejected with 401
    $gateway = app(SandboxPaymentGateway::class);
    $staleTimestamp = (string) now()->subMinutes(10)->timestamp;
    $payload = json_encode([
        'event' => 'payment.succeeded',
        'status' => 'succeeded',
        'amount' => '30.00',
        'external_reference' => $intent1->json('data.external_reference'),
    ], JSON_THROW_ON_ERROR);
    $staleSig = $gateway->signPayload($payload, $staleTimestamp);

    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $staleSig,
        'HTTP_X_PAYMENT_TIMESTAMP' => $staleTimestamp,
    ], $payload)->assertUnauthorized();

    // Mismatched webhook amount rejected with 422
    $badAmountPayload = json_encode([
        'event' => 'payment.succeeded',
        'status' => 'succeeded',
        'amount' => '1.00',
        'external_reference' => $intent1->json('data.external_reference'),
    ], JSON_THROW_ON_ERROR);
    $freshTs = (string) now()->timestamp;
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $gateway->signPayload($badAmountPayload, $freshTs),
        'HTTP_X_PAYMENT_TIMESTAMP' => $freshTs,
    ], $badAmountPayload)->assertUnprocessable()
        ->assertJsonPath('error_code', 'WEBHOOK_AMOUNT_MISMATCH');

    // Missing event/status fails closed (marks Failed) and terminal Failed intent rejects later completion
    $missingStatusPayload = json_encode([
        'external_reference' => $intent2->json('data.external_reference'),
    ], JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $gateway->signPayload($missingStatusPayload, $freshTs),
        'HTTP_X_PAYMENT_TIMESTAMP' => $freshTs,
    ], $missingStatusPayload)->assertOk()
        ->assertJsonPath('data.status', PaymentIntentStatus::Failed->value);

    $resurrectPayload = json_encode([
        'event' => 'payment.succeeded',
        'status' => 'succeeded',
        'amount' => '45.00',
        'external_reference' => $intent2->json('data.external_reference'),
    ], JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_PAYMENT_SIGNATURE' => $gateway->signPayload($resurrectPayload, $freshTs),
        'HTTP_X_PAYMENT_TIMESTAMP' => $freshTs,
    ], $resurrectPayload)->assertConflict()
        ->assertJsonPath('error_code', 'PAYMENT_INTENT_TERMINAL');

    // Outside local/testing (e.g. production), sandbox driver & simulator are strictly forbidden
    $originalEnv = app()->environment();
    app()->detectEnvironment(static fn (): string => 'production');
    try {
        $this->postJson("/api/v1/fines/{$fine1->id}/online-checkout")
            ->assertForbidden()
            ->assertJsonPath('error_code', 'SANDBOX_DISABLED_IN_ENVIRONMENT');

        $this->postJson('/api/v1/payments/sandbox/'.$intent1->json('data.id').'/complete')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'SANDBOX_SIMULATOR_DISABLED');
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnv);
    }
});

test('cover uploads reject non-image extensions and derive stored filenames strictly from server MIME type', function () {
    /** @var TestCase $this */
    Storage::fake('public');

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $book = Book::query()->active()->firstOrFail();
    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

    Sanctum::actingAs($admin);

    // Valid PNG content disguised with a .php filename extension must be rejected by HTTP validation
    $this->post("/api/v1/books/{$book->id}/cover", [
        'cover' => UploadedFile::fake()->createWithContent('cover.php', $tinyPng),
    ], ['Accept' => 'application/json'])->assertUnprocessable()
        ->assertJsonValidationErrors(['cover']);

    // Even if CatalogService::uploadCover is called directly with a .php client name, saved extension comes from MIME
    $disguisedFile = UploadedFile::fake()->createWithContent('evil.php', $tinyPng);
    $updated = app(CatalogService::class)->uploadCover($book, $disguisedFile, $admin);

    expect($updated->cover_image_path)->toEndWith('.png')
        ->and($updated->cover_image_path)->not->toContain('.php');
});

test('dynamic RBAC policies enforce revoked permissions and dashboard fails closed for unauthorized or profile-less roles', function () {
    /** @var TestCase $this */
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $librarianRole = Role::where('slug', 'librarian')->firstOrFail();
    $member = Member::firstOrFail();

    // Revoke members.view from librarian role -> GET /members/{member} must be forbidden immediately
    $membersViewId = Permission::where('slug', 'members.view')->firstOrFail()->id;
    $librarianRole->permissions()->detach($membersViewId);

    Sanctum::actingAs($librarian->fresh(['role.permissions']));
    $this->getJson("/api/v1/members/{$member->id}")->assertForbidden();

    // Custom role with only catalog.view must NOT leak institutional staff dashboard metrics
    $catalogViewId = Permission::where('slug', 'catalog.view')->firstOrFail()->id;
    $customRole = Role::create([
        'name' => 'Guest Reader',
        'slug' => 'guest_reader',
        'description' => 'Read-only catalog viewer',
    ]);
    $customRole->permissions()->sync([$catalogViewId]);

    $customUser = User::create([
        'role_id' => $customRole->id,
        'name' => 'Custom Viewer',
        'email' => 'custom.viewer@library.local',
        'status' => UserStatus::Active,
        'password' => 'StrongPass123!',
    ]);
    $customUser->forceFill(['email_verified_at' => now()])->save();

    Sanctum::actingAs($customUser);
    $this->getJson('/api/v1/dashboard/summary')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'DASHBOARD_FORBIDDEN');

    // Member-role user without a linked Member profile must also fail closed on dashboard
    $memberRole = Role::where('slug', 'member')->firstOrFail();
    $orphanMemberUser = User::create([
        'role_id' => $memberRole->id,
        'name' => 'Orphan Member',
        'email' => 'orphan.member@library.local',
        'status' => UserStatus::Active,
        'password' => 'StrongPass123!',
    ]);
    $orphanMemberUser->forceFill(['email_verified_at' => now()])->save();

    Sanctum::actingAs($orphanMemberUser);
    $this->getJson('/api/v1/dashboard/summary')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'DASHBOARD_FORBIDDEN');
});

test('expired members are blocked from login and tokens, unverified approvals are blocked, and email changes require password', function () {
    /** @var TestCase $this */
    Notification::fake();

    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $member = $memberUser->member()->firstOrFail();
    $token = $memberUser->createToken('test-spa')->plainTextToken;

    // 1. Expired membership blocks both login and existing Bearer tokens
    $member->update(['membership_status' => MembershipStatus::Expired]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'member@library.local',
        'password' => 'password',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'MEMBERSHIP_EXPIRED');

    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'MEMBERSHIP_EXPIRED');

    // Restore member to active for self-service email test
    $member->update(['membership_status' => MembershipStatus::Active]);
    $memberUser->update(['status' => UserStatus::Active]);

    // 2. Self-service email change without current_password rejected (422), succeeds with valid password and triggers re-verification
    Sanctum::actingAs($memberUser);
    $this->patchJson("/api/v1/members/{$member->id}", [
        'email' => 'new.member.email@library.local',
    ])->assertUnprocessable()
        ->assertJsonPath('error_code', 'INVALID_CURRENT_PASSWORD');

    $this->patchJson("/api/v1/members/{$member->id}", [
        'email' => 'new.member.email@library.local',
        'current_password' => 'password',
    ])->assertOk();

    expect($memberUser->fresh()->email)->toBe('new.member.email@library.local')
        ->and($memberUser->fresh()->email_verified_at)->toBeNull();
    Notification::assertSentTo($memberUser->fresh(), VerifyEmailNotification::class);

    // 3. Unverified self-registered member cannot be approved before verifying email
    $this->postJson('/api/v1/public/register', [
        'first_name' => 'Unverified',
        'last_name' => 'Applicant',
        'email' => 'unverified.applicant@example.com',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+63 917 555 0199',
        'address' => 'Davao City',
    ])->assertCreated();

    $pendingMember = Member::whereHas('user', fn ($q) => $q->where('email', 'unverified.applicant@example.com'))->firstOrFail();
    Sanctum::actingAs($librarian);
    $this->postJson("/api/v1/members/{$pendingMember->id}/approve")
        ->assertConflict()
        ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');

    // 4. Non-admin staff cannot mutate a Member record linked to an Admin account
    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $adminMember = Member::create([
        'user_id' => $admin->id,
        'member_number' => 'MBR-ADMIN-9999',
        'first_name' => 'System',
        'last_name' => 'Admin',
        'contact_number' => '+63 900 000 0000',
        'address' => 'Library HQ',
        'membership_status' => MembershipStatus::Active,
        'registered_at' => now(),
    ]);

    $this->patchJson("/api/v1/members/{$adminMember->id}", [
        'email' => 'hijacked.admin@evil.test',
        'membership_status' => MembershipStatus::Suspended->value,
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'CROSS_ROLE_MUTATION_FORBIDDEN');
});

test('governance, state machines, and password-reset anti-enumeration protections hold under edge cases', function () {
    /** @var TestCase $this */
    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $librarianRole = Role::where('slug', 'librarian')->firstOrFail();
    $member = Member::with('user')->firstOrFail();

    // 1. Admin cannot self-suspend or self-demote
    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/users/{$admin->id}", [
        'status' => UserStatus::Suspended->value,
    ])->assertConflict()
        ->assertJsonPath('error_code', 'SELF_GOVERNANCE_LOCKOUT');

    $this->putJson("/api/v1/users/{$admin->id}", [
        'role_id' => $librarianRole->id,
    ])->assertConflict()
        ->assertJsonPath('error_code', 'SELF_GOVERNANCE_LOCKOUT');

    // Changing another user's password revokes their active Sanctum tokens
    $librarian->createToken('old-librarian-device');
    expect($librarian->tokens()->count())->toBe(1);
    $this->putJson("/api/v1/users/{$librarian->id}", [
        'password' => 'RotatedPass123!',
    ])->assertOk();
    expect($librarian->tokens()->count())->toBe(0);

    // 2. Librarian cannot self-approve their own purchase request
    Sanctum::actingAs($librarian);
    $prRes = $this->postJson('/api/v1/purchase-requests', [
        'title' => 'Self Proposed Book',
        'author' => 'Desk Librarian',
    ])->assertCreated();

    $this->postJson('/api/v1/purchase-requests/'.$prRes->json('data.id').'/approve')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'SELF_REVIEW_FORBIDDEN');

    // 3. InventoryService blocks registering copies on archived books and manual ReservedHold tampering
    $book = Book::query()->active()->firstOrFail();
    $copy1 = $book->copies()->where('status', CopyStatus::Available)->firstOrFail();
    $copy2 = BookCopy::create([
        'book_id' => $book->id,
        'accession_number' => 'ACC-ALT-HOLD-01',
        'barcode' => 'BC-ALT-HOLD-01',
        'condition' => 'good',
        'status' => CopyStatus::Available,
        'acquired_at' => now()->toDateString(),
    ]);

    $reservation = app(ReservationService::class)->placeReservation($member, $book, $member->user);
    expect($reservation->status)->toBe(ReservationStatus::ReadyForPickup);
    $heldCopyId = $reservation->fulfilled_copy_id;
    $altCopy = $heldCopyId === $copy1->id ? $copy2 : $copy1;

    // Cannot manually set ReservedHold copy back to Available
    expect(fn () => app(InventoryService::class)->updateCopy(
        BookCopy::findOrFail($heldCopyId),
        ['status' => CopyStatus::Available->value],
        $librarian
    ))->toThrow(DomainException::class);

    // Fulfilling with alternate available copy releases previously held copy cleanly
    $borrowing = app(ReservationService::class)->fulfillReservation($reservation, $librarian, $altCopy);
    expect($borrowing->copy_id)->toBe($altCopy->id)
        ->and(BookCopy::findOrFail($heldCopyId)->status)->toBe(CopyStatus::Available);

    // Unpaid fine exceeding threshold blocks loan renewal
    app(FinePaymentService::class)->assessFine($borrowing, $librarian, '25.00', FineReason::Damaged);
    expect(fn () => app(CirculationService::class)->renew($borrowing, $member->user))
        ->toThrow(DomainException::class);

    // 4. Password reset with bogus token on suspended user does NOT reveal ACCOUNT_INACTIVE (returns uniform 422)
    $suspendedUser = User::where('email', 'member@library.local')->firstOrFail();
    $suspendedUser->update(['status' => UserStatus::Suspended]);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'member@library.local',
        'token' => 'invalid-probe-token',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertUnprocessable()
        ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');

    // 5. ResetPasswordNotification is synchronous (no ShouldQueue) & AuditLog is immutable with recursive redaction
    expect(is_subclass_of(ResetPasswordNotification::class, ShouldQueue::class))->toBeFalse();

    $log = app(AuditLogService::class)->record(
        actor: $admin,
        action: 'security.test_redaction',
        subjectType: User::class,
        subjectId: $admin->id,
        after: [
            'email' => 'admin@library.local',
            'nested' => [
                'password' => 'secret123',
                'webhook_secret' => 'hmac-key',
                'safe_field' => 'ok',
            ],
        ],
    );

    expect($log->after_data['nested'])->not->toHaveKey('password')
        ->and($log->after_data['nested'])->not->toHaveKey('webhook_secret')
        ->and($log->after_data['nested']['safe_field'])->toBe('ok');

    expect(fn () => $log->update(['action' => 'tampered']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);

    // 6. Security headers present on authenticated API responses
    Sanctum::actingAs($admin);
    $res = $this->getJson('/api/v1/auth/me')->assertOk();
    expect($res->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($res->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($res->headers->get('Permissions-Policy'))->toContain('camera=()')
        ->and($res->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; frame-ancestors 'none'")
        ->and($res->headers->get('Cache-Control'))->toContain('no-store')
        ->and($res->headers->has('Strict-Transport-Security'))->toBeFalse();
});

test('security headers emit HSTS on HTTPS requests and raster-safe CSP on public book cover images', function () {
    /** @var TestCase $this */
    $publicDisk = Storage::fake('public');

    $book = Book::query()->active()->firstOrFail();
    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
    $path = 'book-covers/test-cover.png';
    $publicDisk->put($path, (string) $tinyPng);
    $book->update(['cover_image_path' => $path]);

    $coverRes = $this->get("https://library.chainbudget.cc/api/v1/public/books/{$book->id}/cover")->assertOk();
    expect($coverRes->headers->get('Content-Type'))->toStartWith('image/png')
        ->and($coverRes->headers->get('Content-Security-Policy'))
        ->toBe("default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'none'")
        ->and($coverRes->headers->get('Strict-Transport-Security'))
        ->toBe('max-age=31536000; includeSubDomains')
        ->and($coverRes->headers->get('Cache-Control'))->toContain('public')
        ->and($coverRes->headers->get('Cache-Control'))->toContain('max-age=86400');

    $jsonRes = $this->getJson('https://library.chainbudget.cc/api/v1/public/policies')->assertOk();
    expect($jsonRes->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; frame-ancestors 'none'")
        ->and($jsonRes->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains');
});
