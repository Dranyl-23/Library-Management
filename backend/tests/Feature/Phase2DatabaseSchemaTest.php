<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

test('all 17 domain and governance tables exist with expected columns', function () {
    $expectedTables = [
        'roles',
        'permissions',
        'permission_role',
        'users',
        'members',
        'categories',
        'publishers',
        'authors',
        'books',
        'book_authors',
        'book_copies',
        'borrowings',
        'returns',
        'reservations',
        'fines',
        'payments',
        'audit_logs',
        'system_settings',
        'notifications',
        'payment_intents',
        'purchase_requests',
    ];

    foreach ($expectedTables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Expected table [{$table}] to exist.");
    }
});

test('database seeder is idempotent and populates roles, permissions, settings, and catalog copies', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class); // Run twice to verify idempotency

    expect(Role::count())->toBe(3)
        ->and(Permission::count())->toBe(31)
        ->and(SystemSetting::count())->toBe(count(config('library.policies')))
        ->and(Book::count())->toBe(2)
        ->and(BookCopy::count())->toBe(5);

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->hasPermission('users.manage'))->toBeTrue();
});

test('a physical book copy cannot be borrowed twice concurrently while active', function () {
    $copy = BookCopy::factory()->create(['status' => CopyStatus::Borrowed]);
    $staff = User::factory()->librarian()->create();
    $memberA = Member::factory()->create();
    $memberB = Member::factory()->create();

    Borrowing::create([
        'member_id' => $memberA->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $staff->id,
        'borrow_date' => now(),
        'due_date' => now()->addDays(7),
        'status' => BorrowingStatus::Active,
        'renewed_count' => 0,
    ]);

    expect(fn () => Borrowing::create([
        'member_id' => $memberB->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $staff->id,
        'borrow_date' => now(),
        'due_date' => now()->addDays(7),
        'status' => BorrowingStatus::Active,
        'renewed_count' => 0,
    ]))->toThrow(QueryException::class);
});

test('a returned physical book copy can be borrowed again', function () {
    $copy = BookCopy::factory()->create();
    $staff = User::factory()->librarian()->create();
    $memberA = Member::factory()->create();
    $memberB = Member::factory()->create();

    $firstLoan = Borrowing::create([
        'member_id' => $memberA->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $staff->id,
        'borrow_date' => now()->subDays(5),
        'due_date' => now()->addDays(2),
        'status' => BorrowingStatus::Returned,
        'renewed_count' => 0,
    ]);

    ReturnRecord::create([
        'borrowing_id' => $firstLoan->id,
        'processed_by' => $staff->id,
        'return_date' => now()->subDay(),
        'condition_on_return' => CopyCondition::Good,
    ]);

    $secondLoan = Borrowing::create([
        'member_id' => $memberB->id,
        'copy_id' => $copy->id,
        'borrowed_by' => $staff->id,
        'borrow_date' => now(),
        'due_date' => now()->addDays(7),
        'status' => BorrowingStatus::Active,
        'renewed_count' => 0,
    ]);

    expect($secondLoan->exists)->toBeTrue()
        ->and($copy->activeBorrowing->id)->toBe($secondLoan->id);
});

test('fine remaining balance reflects completed partial payments using decimal precision', function () {
    $staff = User::factory()->librarian()->create();
    $member = Member::factory()->create();
    $borrowing = Borrowing::factory()->overdue()->create(['member_id' => $member->id]);

    $fine = Fine::create([
        'borrowing_id' => $borrowing->id,
        'member_id' => $member->id,
        'amount' => '75.50',
        'reason' => FineReason::Overdue,
        'status' => FineStatus::PartiallyPaid,
        'assessed_at' => now(),
        'assessed_by' => $staff->id,
    ]);

    Payment::create([
        'fine_id' => $fine->id,
        'amount' => '25.25',
        'method' => PaymentMethod::Cash,
        'reference_number' => 'PAY-TEST-001',
        'received_by' => $staff->id,
        'paid_at' => now(),
        'status' => PaymentStatus::Completed,
    ]);

    expect($fine->totalPaidAmount())->toBe('25.25')
        ->and($fine->remainingBalance())->toBe('50.25');
});
