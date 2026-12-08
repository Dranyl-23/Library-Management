<?php

use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OverdueLoanReminderNotification;
use App\Notifications\ReservationReadyForPickupNotification;
use App\Notifications\ResetPasswordNotification;
use App\Services\CirculationService;
use App\Services\FinePaymentService;
use App\Services\MemberService;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

test('reservation holds and overdue loans dispatch queued database & mail notifications and enforce ownership isolation', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberA = Member::with('user')->firstOrFail();
    $memberB = app(MemberService::class)->registerMember([
        'email' => 'notif.member@library.local',
        'first_name' => 'Ana',
        'last_name' => 'Lopez',
        'contact_number' => '+63 917 888 9999',
        'address' => 'Pasig City',
    ], $staff);
    $memberB->user->forceFill(['email_verified_at' => now()])->save();

    $books = Book::with('copies')->take(2)->get();

    // Immediate pickup hold notifies Member A (queue sync driver persists database notification immediately)
    app(ReservationService::class)->placeReservation($memberA, $books[0], $memberA->user);

    // Overdue loan notifies Member B when circulation command runs
    $loan = app(CirculationService::class)->checkout($memberB, $books[1]->copies->firstOrFail(), $staff);
    $loan->update(['due_date' => now()->subDays(2)]);
    $this->artisan('library:process-circulation')->assertSuccessful();

    // Member A lists own notifications
    $listA = $this->actingAs($memberA->user, 'sanctum')
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonPath('data.0.category', 'reservation_ready');

    $notifAId = $listA->json('data.0.id');

    // Member B cannot read/mark Member A's notification (returns 404 to prevent enumeration)
    $this->actingAs($memberB->user, 'sanctum')
        ->patchJson("/api/v1/notifications/{$notifAId}/read")
        ->assertNotFound();

    // Member A marks notification read
    $this->actingAs($memberA->user, 'sanctum')
        ->patchJson("/api/v1/notifications/{$notifAId}/read")
        ->assertOk();

    $this->actingAs($memberA->user, 'sanctum')
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    // Member B marks all read
    $this->actingAs($memberB->user, 'sanctum')
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonPath('data.0.category', 'loan_overdue');

    $this->actingAs($memberB->user, 'sanctum')
        ->postJson('/api/v1/notifications/read-all')
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    // Verify notification classes deliver to both database & mail channels
    Notification::fake();
    $memberA->user->notify(new ReservationReadyForPickupNotification($books[0]->reservations()->firstOrFail()));
    $memberB->user->notify(new OverdueLoanReminderNotification($loan->fresh()));
    Notification::assertSentTo($memberA->user, ReservationReadyForPickupNotification::class);
    Notification::assertSentTo($memberB->user, OverdueLoanReminderNotification::class);
});

test('self-service password reset prevents user enumeration, resets password, and revokes existing sanctum tokens', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $existingToken = $memberUser->createToken('old-device')->plainTextToken;

    // Unknown email still returns generic 200 without sending notification
    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'nonexistent@library.local',
    ])->assertOk();

    Notification::assertNothingSent();

    // Known active user receives queued ResetPasswordNotification
    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'member@library.local',
    ])->assertOk();

    $capturedToken = null;
    Notification::assertSentTo($memberUser, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$capturedToken, $memberUser): bool {
        $capturedToken = $notification->token;
        $mail = $notification->toMail($memberUser);

        return str_contains($mail->actionUrl, '/reset-password?token=');
    });

    expect($capturedToken)->not->toBeNull();

    // Invalid token returns 422
    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'member@library.local',
        'token' => 'wrong-token-value',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertUnprocessable()
        ->assertJsonPath('error_code', 'INVALID_RESET_TOKEN');

    // Valid reset updates password and revokes all Sanctum tokens
    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'member@library.local',
        'token' => $capturedToken,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertOk();

    expect(Hash::check('newpassword123', $memberUser->fresh()->password))->toBeTrue()
        ->and($memberUser->tokens()->count())->toBe(0);

    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$existingToken}")
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    // 4th password-reset request within 1 minute for the same email+IP is rate-limited (429)
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'member@library.local'])->assertOk();
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'member@library.local'])->assertOk();
    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'member@library.local',
    ])->assertTooManyRequests();
});

test('suspended user accounts cannot complete a password reset', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $memberUser = User::where('email', 'member@library.local')->firstOrFail();
    $suspendedToken = Password::createToken($memberUser);
    $memberUser->update(['status' => UserStatus::Suspended]);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'member@library.local',
        'token' => $suspendedToken,
        'password' => 'anotherpass123',
        'password_confirmation' => 'anotherpass123',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'ACCOUNT_INACTIVE');
});

test('admin can void a payment and fine status recalculates atomically while non-admins are forbidden', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = Member::with('user')->firstOrFail();
    $copy = BookCopy::firstOrFail();

    $loan = app(CirculationService::class)->checkout($member, $copy, $librarian);
    $fineService = app(FinePaymentService::class);
    $fine = $fineService->assessFine($loan, $librarian, '100.00', FineReason::Damaged);

    $payment1 = $fineService->recordPayment($fine, $librarian, '40.00', PaymentMethod::Cash, 'OR-VOID-001');
    $payment2 = $fineService->recordPayment($fine, $librarian, '60.00', PaymentMethod::Card, 'OR-VOID-002');
    expect($fine->fresh()->status)->toBe(FineStatus::Paid);

    // Librarian and Member cannot void payments
    $this->actingAs($librarian, 'sanctum')
        ->postJson("/api/v1/payments/{$payment2->id}/void", ['void_reason' => 'Duplicate entry'])
        ->assertForbidden();

    $this->actingAs($member->user, 'sanctum')
        ->postJson("/api/v1/payments/{$payment2->id}/void", ['void_reason' => 'Self refund attempt'])
        ->assertForbidden();

    // Admin voids payment2 (60.00) -> fine reverts from Paid to PartiallyPaid (remaining 60.00)
    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/payments/{$payment2->id}/void", [
            'void_reason' => 'Card terminal reversed charge',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', PaymentStatus::Voided->value)
        ->assertJsonPath('data.void_reason', 'Card terminal reversed charge');

    expect($fine->fresh()->status)->toBe(FineStatus::PartiallyPaid)
        ->and($fine->fresh()->remainingBalance())->toBe('60.00');

    // Voiding an already-voided payment fails with 409
    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/payments/{$payment2->id}/void", [
            'void_reason' => 'Second attempt',
        ])
        ->assertConflict()
        ->assertJsonPath('error_code', 'PAYMENT_ALREADY_VOIDED');

    // Admin voids payment1 (40.00) -> fine reverts to Unpaid (remaining 100.00)
    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/payments/{$payment1->id}/void", [
            'void_reason' => 'Entered against wrong fine record',
        ])
        ->assertOk();

    expect($fine->fresh()->status)->toBe(FineStatus::Unpaid)
        ->and($fine->fresh()->remainingBalance())->toBe('100.00')
        ->and(AuditLog::where('action', 'payment.voided')->count())->toBe(2);
});

test('catalog, circulation, fines, and reports stay free of N+1 query regressions under realistic volume', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $category = Category::firstOrFail();

    // Seed realistic dataset: 40 books, 80 copies, 20 members, 25 borrowings, 20 fines with payments
    $books = Book::factory()->count(40)->create(['category_id' => $category->id]);
    $copies = collect();
    foreach ($books as $book) {
        $copies->push(BookCopy::factory()->create(['book_id' => $book->id]));
        $copies->push(BookCopy::factory()->create(['book_id' => $book->id]));
    }
    $members = Member::factory()->count(20)->create();

    foreach ($copies->take(25) as $idx => $copy) {
        $member = $members[$idx % $members->count()];
        $loan = Borrowing::factory()->create([
            'member_id' => $member->id,
            'copy_id' => $copy->id,
            'borrowed_by' => $staff->id,
        ]);

        if ($idx < 20) {
            $fine = Fine::factory()->create([
                'borrowing_id' => $loan->id,
                'member_id' => $member->id,
                'amount' => '50.00',
                'status' => FineStatus::PartiallyPaid,
                'assessed_by' => $staff->id,
            ]);

            Payment::factory()->create([
                'fine_id' => $fine->id,
                'amount' => '20.00',
                'received_by' => $staff->id,
                'status' => PaymentStatus::Completed,
            ]);
        }
    }

    $endpoints = [
        '/api/v1/books?per_page=25',
        '/api/v1/borrowings?per_page=25',
        '/api/v1/fines?per_page=25',
        '/api/v1/reports/circulation?per_page=25',
        '/api/v1/reports/fines?per_page=25',
    ];

    foreach ($endpoints as $endpoint) {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($staff, 'sanctum')
            ->getJson($endpoint)
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Constant-time query count (bounded well below N=25 rows)
        expect($queryCount)->toBeLessThanOrEqual(12, "Endpoint {$endpoint} executed {$queryCount} queries.");
    }
});
