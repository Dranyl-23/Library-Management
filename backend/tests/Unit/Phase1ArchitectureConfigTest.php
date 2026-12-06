<?php

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentIntentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\ReservationStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use Tests\TestCase;

uses(TestCase::class);

test('library policy defaults and role permissions matrix are configured', function () {
    $policies = config('library.policies');

    expect($policies)->toBeArray()
        ->and($policies['max_active_loans'])->toBe(3)
        ->and($policies['loan_duration_days'])->toBe(7)
        ->and($policies['max_renewals'])->toBe(1)
        ->and($policies['daily_fine_rate'])->toBe('10.00')
        ->and($policies['fine_grace_period_days'])->toBe(0)
        ->and($policies['reservation_hold_hours'])->toBe(48);

    $roles = config('library.roles');
    expect(array_keys($roles))->toBe(['admin', 'librarian', 'member']);

    $permissions = config('library.permissions');
    expect($permissions)->toBeArray()->not->toBeEmpty();
});

test('domain backed string enums match specification values', function () {
    expect(array_column(RoleSlug::cases(), 'value'))->toBe(['admin', 'librarian', 'member'])
        ->and(array_column(UserStatus::cases(), 'value'))->toBe(['active', 'pending', 'inactive', 'suspended'])
        ->and(array_column(MembershipStatus::cases(), 'value'))->toBe(['active', 'pending', 'inactive', 'suspended', 'expired', 'rejected'])
        ->and(array_column(CopyCondition::cases(), 'value'))->toBe(['new', 'good', 'fair', 'damaged', 'lost'])
        ->and(array_column(CopyStatus::cases(), 'value'))->toBe(['available', 'borrowed', 'reserved_hold', 'maintenance', 'lost', 'archived'])
        ->and(array_column(BorrowingStatus::cases(), 'value'))->toBe(['active', 'returned', 'overdue', 'lost'])
        ->and(array_column(ReservationStatus::cases(), 'value'))->toBe(['pending', 'ready_for_pickup', 'fulfilled', 'cancelled', 'expired'])
        ->and(array_column(FineReason::cases(), 'value'))->toBe(['overdue', 'damaged', 'lost'])
        ->and(array_column(FineStatus::cases(), 'value'))->toBe(['unpaid', 'partially_paid', 'paid', 'waived'])
        ->and(array_column(PaymentMethod::cases(), 'value'))->toBe(['cash', 'card', 'online', 'bank_transfer'])
        ->and(array_column(PaymentStatus::cases(), 'value'))->toBe(['completed', 'voided'])
        ->and(array_column(PaymentIntentStatus::cases(), 'value'))->toBe(['pending', 'completed', 'failed', 'expired'])
        ->and(array_column(PurchaseRequestStatus::cases(), 'value'))->toBe(['pending', 'approved', 'ordered', 'received', 'rejected']);
});
