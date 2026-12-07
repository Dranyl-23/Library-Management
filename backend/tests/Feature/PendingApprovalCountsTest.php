<?php

use App\Enums\MembershipStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

test('pending-counts endpoint returns accurate staff approval counts and hides them from members', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $existingMemberUser = User::where('email', 'member@library.local')->firstOrFail();
    $memberRole = Role::where('slug', RoleSlug::Member->value)->firstOrFail();

    // 1 verified pending member
    $verifiedUser = User::create([
        'role_id' => $memberRole->id,
        'name' => 'Verified Applicant',
        'email' => 'verified.applicant@example.com',
        'status' => UserStatus::Pending,
        'password' => 'SecretPass123!',
    ]);
    $verifiedUser->forceFill(['email_verified_at' => now()])->save();

    $verifiedMember = Member::create([
        'user_id' => $verifiedUser->id,
        'member_number' => 'MBR-2026-9001',
        'first_name' => 'Verified',
        'last_name' => 'Applicant',
        'contact_number' => '+639171112222',
        'address' => 'Campus',
        'membership_status' => MembershipStatus::Pending,
        'registered_at' => now(),
    ]);

    // 1 unverified pending member
    $unverifiedUser = User::create([
        'role_id' => $memberRole->id,
        'name' => 'Unverified Applicant',
        'email' => 'unverified.applicant@example.com',
        'status' => UserStatus::Pending,
        'password' => 'SecretPass123!',
    ]);
    Member::create([
        'user_id' => $unverifiedUser->id,
        'member_number' => 'MBR-2026-9002',
        'first_name' => 'Unverified',
        'last_name' => 'Applicant',
        'contact_number' => '+639171113333',
        'address' => 'Campus',
        'membership_status' => MembershipStatus::Pending,
        'registered_at' => now(),
    ]);

    // 1 pending + 1 approved purchase request
    PurchaseRequest::create([
        'requested_by_user_id' => $existingMemberUser->id,
        'member_id' => $existingMemberUser->member->id,
        'title' => 'Pending Acquisition Title',
        'status' => PurchaseRequestStatus::Pending,
    ]);
    PurchaseRequest::create([
        'requested_by_user_id' => $existingMemberUser->id,
        'member_id' => $existingMemberUser->member->id,
        'title' => 'Already Approved Title',
        'status' => PurchaseRequestStatus::Approved,
    ]);

    // Admin sees full pending counts
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/dashboard/pending-counts')
        ->assertOk()
        ->assertJsonPath('data.pending_members', 2)
        ->assertJsonPath('data.pending_verified_members', 1)
        ->assertJsonPath('data.pending_purchase_requests', 1);

    // Librarian also sees pending counts
    Sanctum::actingAs($librarian);
    $this->getJson('/api/v1/dashboard/pending-counts')
        ->assertOk()
        ->assertJsonPath('data.pending_members', 2)
        ->assertJsonPath('data.pending_verified_members', 1)
        ->assertJsonPath('data.pending_purchase_requests', 1);

    // Regular member does not see staff approval queues
    Sanctum::actingAs($existingMemberUser);
    $this->getJson('/api/v1/dashboard/pending-counts')
        ->assertOk()
        ->assertJsonPath('data.pending_members', 0)
        ->assertJsonPath('data.pending_verified_members', 0)
        ->assertJsonPath('data.pending_purchase_requests', 0);

    // Approving the verified applicant decrements both pending member counters
    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/members/{$verifiedMember->id}/approve")->assertOk();

    $this->getJson('/api/v1/dashboard/pending-counts')
        ->assertOk()
        ->assertJsonPath('data.pending_members', 1)
        ->assertJsonPath('data.pending_verified_members', 0)
        ->assertJsonPath('data.pending_purchase_requests', 1);
});
