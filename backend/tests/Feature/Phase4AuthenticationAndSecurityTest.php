<?php

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\MemberService;
use App\Services\ReservationService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

test('user can login with valid credentials, access /auth/me with bearer token, and logout', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $loginResponse = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@library.local',
        'password' => 'password',
    ]);

    $loginResponse->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => [
                'user' => ['id', 'name', 'email', 'status', 'role'],
                'token',
            ],
        ]);

    $token = $loginResponse->json('data.token');

    $meResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/me');

    $meResponse->assertOk()
        ->assertJsonPath('data.email', 'admin@library.local')
        ->assertJsonPath('data.role.slug', 'admin');

    $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/auth/logout');

    $logoutResponse->assertNoContent();
});

test('suspended or inactive accounts cannot login or use existing tokens', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $user = User::where('email', 'librarian@library.local')->firstOrFail();
    $token = $user->createToken('test-token')->plainTextToken;

    $user->update(['status' => UserStatus::Suspended]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'librarian@library.local',
        'password' => 'password',
    ])->assertStatus(403)
        ->assertJsonPath('error_code', 'ACCOUNT_INACTIVE');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/auth/me')
        ->assertStatus(403)
        ->assertJsonPath('error_code', 'ACCOUNT_INACTIVE');
});

test('role and permission boundaries block librarians from admin routes and members from staff routes', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberUser = User::where('email', 'member@library.local')->firstOrFail();

    // Librarian cannot access Admin-only /users, /settings, /audit-logs, or /fines/{fine}/waive
    $this->actingAs($librarian, 'sanctum')
        ->getJson('/api/v1/users')
        ->assertStatus(403);

    $this->actingAs($librarian, 'sanctum')
        ->getJson('/api/v1/audit-logs')
        ->assertStatus(403);

    // Member cannot create books, view all members, or checkout books
    $this->actingAs($memberUser, 'sanctum')
        ->postJson('/api/v1/books', ['title' => 'Unauthorized Book', 'category_id' => 1])
        ->assertStatus(403);

    $this->actingAs($memberUser, 'sanctum')
        ->getJson('/api/v1/members')
        ->assertStatus(403);

    $this->actingAs($memberUser, 'sanctum')
        ->postJson('/api/v1/borrowings', ['member_id' => 1, 'copy_id' => 1])
        ->assertStatus(403);
});

test('IDOR / BOLA protection prevents Member A from viewing or modifying Member B records', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('email', 'librarian@library.local')->firstOrFail();
    $memberA = Member::firstOrFail();
    $memberB = app(MemberService::class)->registerMember([
        'email' => 'member.b@library.local',
        'first_name' => 'Pedro',
        'last_name' => 'Penduko',
        'contact_number' => '+63 919 000 1111',
        'address' => 'Cebu City',
    ], $staff);

    $copy = BookCopy::firstOrFail();
    $book = Book::firstOrFail();

    $memberBLoan = app(CirculationService::class)->checkout($memberB, $copy, $staff);
    $memberBReservation = app(ReservationService::class)->placeReservation($memberB, Book::where('id', '!=', $book->id)->firstOrFail(), $memberB->user);

    // Member A cannot view Member B's profile
    $this->actingAs($memberA->user, 'sanctum')
        ->getJson("/api/v1/members/{$memberB->id}")
        ->assertStatus(403);

    // Member A cannot view Member B's borrowing
    $this->actingAs($memberA->user, 'sanctum')
        ->getJson("/api/v1/borrowings/{$memberBLoan->id}")
        ->assertStatus(403);

    // Member A cannot cancel Member B's reservation
    $this->actingAs($memberA->user, 'sanctum')
        ->postJson("/api/v1/reservations/{$memberBReservation->id}/cancel")
        ->assertStatus(403);

    // Member A cannot escalate their own membership_status via profile update
    $this->actingAs($memberA->user, 'sanctum')
        ->patchJson("/api/v1/members/{$memberA->id}", [
            'address' => 'Updated Manila Address',
            'membership_status' => MembershipStatus::Suspended->value,
            'member_number' => 'HACKED-0001',
        ])->assertOk();

    expect($memberA->fresh()->address)->toBe('Updated Manila Address')
        ->and($memberA->fresh()->membership_status)->toBe(MembershipStatus::Active)
        ->and($memberA->fresh()->member_number)->toBe('MBR-2026-0001');
});
