<?php

use App\Enums\RoleSlug;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

test('VerifyEmailNotification sends synchronously with context-specific copy and Resend SDK is installed', function () {
    $notification = new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED);

    expect($notification)->not->toBeInstanceOf(ShouldQueue::class)
        ->and(config('mail.mailers.resend.transport'))->toBe('resend')
        ->and(class_exists('Resend'))->toBeTrue();

    $user = new User([
        'name' => 'Desk Librarian',
        'email' => 'desk@chainbudget.cc',
    ]);
    $user->id = 42;

    $createdMail = (new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED))->toMail($user);
    $changeMail = (new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_EMAIL_CHANGE))->toMail($user);
    $regMail = (new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_REGISTRATION))->toMail($user);

    expect($createdMail->subject)->toBe('Verify Your Folio Account Email')
        ->and($changeMail->subject)->toBe('Confirm Your New Folio Email Address')
        ->and($regMail->subject)->toBe('Verify Your Folio Email Address');
});

test('admin-created staff and staff-registered members must verify email before signing in', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarianRole = Role::where('slug', RoleSlug::Librarian->value)->firstOrFail();

    // 1. Admin creates a Librarian account -> unverified, email sent immediately
    Sanctum::actingAs($admin);
    $createRes = $this->postJson('/api/v1/users', [
        'name' => 'New Librarian',
        'email' => 'new.librarian@chainbudget.cc',
        'role_id' => $librarianRole->id,
        'status' => 'active',
        'password' => 'StrongPass123!',
    ]);

    $createRes->assertCreated()
        ->assertJsonPath('data.email_verified', false)
        ->assertJsonPath('data.email_verified_at', null);

    $newLibrarian = User::where('email', 'new.librarian@chainbudget.cc')->firstOrFail();
    expect($newLibrarian->email_verified_at)->toBeNull();

    Notification::assertSentTo(
        $newLibrarian,
        VerifyEmailNotification::class,
        fn (VerifyEmailNotification $n) => $n->context === VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED,
    );

    // 2. Login blocked with EMAIL_UNVERIFIED until verified
    $this->postJson('/api/v1/auth/login', [
        'email' => 'new.librarian@chainbudget.cc',
        'password' => 'StrongPass123!',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'EMAIL_UNVERIFIED');

    // 3. Admin can resend verification email for unverified account
    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/users/{$newLibrarian->id}/resend-verification")
        ->assertOk();

    // 4. Signed verification link verifies account and reports requires_approval = false
    $signedPath = URL::temporarySignedRoute(
        name: 'api.v1.auth.email.verify',
        expiration: now()->addHours(24),
        parameters: [
            'id' => $newLibrarian->id,
            'hash' => sha1($newLibrarian->email),
        ],
        absolute: false,
    );

    $this->getJson($signedPath)
        ->assertOk()
        ->assertJsonPath('data.email_verified', true)
        ->assertJsonPath('data.requires_approval', false);

    // 5. Resending for an already verified account returns 409
    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/users/{$newLibrarian->id}/resend-verification")
        ->assertConflict()
        ->assertJsonPath('error_code', 'EMAIL_ALREADY_VERIFIED');

    // 6. Login now succeeds
    $this->postJson('/api/v1/auth/login', [
        'email' => 'new.librarian@chainbudget.cc',
        'password' => 'StrongPass123!',
    ])->assertOk()
        ->assertJsonPath('data.user.email_verified', true);

    // 7. Staff-registered member also requires email verification before login
    $verifiedLibrarian = $newLibrarian->fresh();
    Sanctum::actingAs($verifiedLibrarian);
    $this->postJson('/api/v1/members', [
        'email' => 'desk.member@chainbudget.cc',
        'password' => 'MemberPass123!',
        'first_name' => 'Carlo',
        'last_name' => 'Mendoza',
        'contact_number' => '+63 917 555 8888',
        'address' => 'Davao City',
    ])->assertCreated();

    $member = Member::with('user')
        ->whereHas('user', fn ($q) => $q->where('email', 'desk.member@chainbudget.cc'))
        ->firstOrFail();

    expect($member->user->email_verified_at)->toBeNull();
    Notification::assertSentTo($member->user, VerifyEmailNotification::class);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'desk.member@chainbudget.cc',
        'password' => 'MemberPass123!',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'EMAIL_UNVERIFIED');

    Sanctum::actingAs($verifiedLibrarian);
    $this->postJson("/api/v1/members/{$member->id}/resend-verification")->assertOk();
});

test('changing any user email resets verification, revokes active tokens, and blocks API until re-verified', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();

    // Librarian logs in and gets a live Sanctum bearer token
    $loginRes = $this->postJson('/api/v1/auth/login', [
        'email' => 'librarian@library.local',
        'password' => 'password',
    ])->assertOk();
    $libToken = $loginRes->json('data.token');

    // Admin updates the librarian's email address
    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/users/{$librarian->id}", [
        'email' => 'librarian.updated@chainbudget.cc',
    ])->assertOk()
        ->assertJsonPath('data.email_verified', false);

    $freshLibrarian = $librarian->fresh();
    expect($freshLibrarian->email)->toBe('librarian.updated@chainbudget.cc')
        ->and($freshLibrarian->email_verified_at)->toBeNull()
        ->and($freshLibrarian->tokens()->count())->toBe(0);

    Notification::assertSentTo(
        $freshLibrarian,
        VerifyEmailNotification::class,
        fn (VerifyEmailNotification $n) => $n->context === VerifyEmailNotification::CONTEXT_EMAIL_CHANGE,
    );

    // Previous token is immediately rejected
    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$libToken}")
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    // Even if a fresh token existed on an unverified user, EnsureAccountIsActive blocks with 403 EMAIL_UNVERIFIED
    $unverifiedToken = $freshLibrarian->createToken('test-unverified')->plainTextToken;
    Auth::forgetGuards();
    $this->withHeader('Authorization', "Bearer {$unverifiedToken}")
        ->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'EMAIL_UNVERIFIED');

    expect($freshLibrarian->tokens()->count())->toBe(0);

    // Verifying the new email restores login cleanly
    $signedPath = URL::temporarySignedRoute(
        name: 'api.v1.auth.email.verify',
        expiration: now()->addHours(24),
        parameters: [
            'id' => $freshLibrarian->id,
            'hash' => sha1($freshLibrarian->email),
        ],
        absolute: false,
    );
    $this->getJson($signedPath)->assertOk();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'librarian.updated@chainbudget.cc',
        'password' => 'password',
    ])->assertOk();
});
