<?php

use App\Models\Borrowing;
use App\Models\User;
use App\Notifications\DueSoonReminderNotification;
use App\Notifications\StaffOperationalAlertNotification;
use App\Notifications\SystemTestEmailNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

test('admin can edit institutional profile, toggle public registration, send test email, view history, and reset defaults', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    Sanctum::actingAs($admin);

    // Index returns merged editable policy + institutional profile keys and mail metadata
    $this->getJson('/api/v1/settings')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta' => ['mail_mailer', 'mail_from_address']])
        ->assertJsonFragment(['setting_key' => 'library_name'])
        ->assertJsonFragment(['setting_key' => 'allow_public_registration']);

    // Update library name + disable public self-registration + custom reminder window
    $this->putJson('/api/v1/settings', [
        'settings' => [
            ['setting_key' => 'library_name', 'value' => 'St. Thomas Academic Library'],
            ['setting_key' => 'allow_public_registration', 'value' => false],
            ['setting_key' => 'due_soon_reminder_hours', 'value' => 48],
        ],
    ])->assertOk();

    // Public policies immediately reflect live institutional updates
    $this->getJson('/api/v1/public/policies')
        ->assertOk()
        ->assertJsonPath('data.library.library_name', 'St. Thomas Academic Library')
        ->assertJsonPath('data.policies.allow_public_registration', false)
        ->assertJsonPath('data.policies.due_soon_reminder_hours', 48);

    // Public self-registration is blocked while toggle is off
    $this->postJson('/api/v1/public/register', [
        'first_name' => 'Blocked',
        'last_name' => 'Student',
        'email' => 'blocked.student@example.com',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+639171234567',
        'address' => 'Campus',
    ])->assertForbidden()
        ->assertJsonPath('error_code', 'PUBLIC_REGISTRATION_DISABLED');

    // Diagnostic test email dispatches SystemTestEmailNotification synchronously
    $this->postJson('/api/v1/settings/test-email', [
        'recipient_email' => 'ops-check@example.com',
    ])->assertOk()
        ->assertJsonPath('data.recipient_email', 'ops-check@example.com');

    Notification::assertSentOnDemand(SystemTestEmailNotification::class);

    // Reset defaults restores allow_public_registration=true and default library_name
    $this->postJson('/api/v1/settings/reset-defaults')->assertOk();

    $this->getJson('/api/v1/public/policies')
        ->assertOk()
        ->assertJsonPath('data.policies.allow_public_registration', true)
        ->assertJsonPath('data.library.library_name', config('library.public_info.library_name'));

    // Settings history records update, test email, and reset actions
    $this->getJson('/api/v1/settings/history')
        ->assertOk()
        ->assertJsonFragment(['action' => 'system_settings.updated'])
        ->assertJsonFragment(['action' => 'system_settings.test_email_sent'])
        ->assertJsonFragment(['action' => 'system_settings.reset_defaults']);
});

test('staff can update own profile and changing email enforces password check, token revocation, and verification', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $token = $librarian->createToken('desk-pc')->plainTextToken;

    // Name-only update works without password
    $this->withToken($token)
        ->putJson('/api/v1/auth/profile', [
            'name' => 'Senior Head Librarian',
            'email' => 'librarian@library.local',
        ])
        ->assertOk()
        ->assertJsonPath('email_changed', false)
        ->assertJsonPath('data.name', 'Senior Head Librarian');

    // Changing email without valid current password fails 422
    $this->withToken($token)
        ->putJson('/api/v1/auth/profile', [
            'name' => 'Senior Head Librarian',
            'email' => 'new.librarian@library.local',
            'current_password' => 'wrong-password',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'INVALID_CURRENT_PASSWORD');

    // Changing email with valid password succeeds, resets verification, revokes tokens, and notifies
    $this->withToken($token)
        ->putJson('/api/v1/auth/profile', [
            'name' => 'Senior Head Librarian',
            'email' => 'new.librarian@library.local',
            'current_password' => 'password',
        ])
        ->assertOk()
        ->assertJsonPath('email_changed', true);

    $fresh = $librarian->fresh();
    expect($fresh->email)->toBe('new.librarian@library.local')
        ->and($fresh->email_verified_at)->toBeNull()
        ->and($fresh->tokens()->count())->toBe(0);

    Notification::assertSentTo(
        $fresh,
        VerifyEmailNotification::class,
        fn (VerifyEmailNotification $n) => $n->context === VerifyEmailNotification::CONTEXT_EMAIL_CHANGE
    );
});

test('users can list and revoke own active sessions with strict IDOR protection and view own security activity', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $member = User::where('email', 'member@library.local')->firstOrFail();
    $admin = User::where('email', 'admin@library.local')->firstOrFail();

    $memberTokenA = $member->createToken('laptop-chrome');
    $memberTokenB = $member->createToken('phone-safari');
    $memberTokenC = $member->createToken('library-kiosk');
    $adminToken = $admin->createToken('admin-workstation');

    // List active sessions shows all 3 member tokens with current flagged
    $this->withToken($memberTokenA->plainTextToken)
        ->getJson('/api/v1/auth/sessions')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['id' => $memberTokenA->accessToken->id, 'is_current' => true])
        ->assertJsonFragment(['id' => $memberTokenB->accessToken->id, 'is_current' => false]);

    // Cannot revoke own active current session (422)
    $this->withToken($memberTokenA->plainTextToken)
        ->deleteJson("/api/v1/auth/sessions/{$memberTokenA->accessToken->id}")
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'CURRENT_SESSION_PROTECTED');

    // IDOR check: member cannot revoke admin's token (404)
    $this->withToken($memberTokenA->plainTextToken)
        ->deleteJson("/api/v1/auth/sessions/{$adminToken->accessToken->id}")
        ->assertNotFound();
    expect($admin->tokens()->whereKey($adminToken->accessToken->id)->exists())->toBeTrue();

    // Revoking single other session works
    $this->withToken($memberTokenA->plainTextToken)
        ->deleteJson("/api/v1/auth/sessions/{$memberTokenB->accessToken->id}")
        ->assertOk();
    expect($member->tokens()->whereKey($memberTokenB->accessToken->id)->exists())->toBeFalse();

    // Sign out all other devices revokes remaining other session(s) while preserving current
    $this->withToken($memberTokenA->plainTextToken)
        ->deleteJson('/api/v1/auth/sessions')
        ->assertOk()
        ->assertJsonPath('data.revoked_count', 1);
    expect($member->tokens()->count())->toBe(1)
        ->and($member->tokens()->first()->id)->toBe($memberTokenA->accessToken->id);

    // Security activity contains own session revocation logs
    $this->withToken($memberTokenA->plainTextToken)
        ->getJson('/api/v1/auth/security-activity')
        ->assertOk()
        ->assertJsonFragment(['action' => 'auth.session_revoked'])
        ->assertJsonFragment(['action' => 'auth.sessions_revoked']);
});

test('user preferences persist and optional reminder notifications honor email opt-out while keeping database channel', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $member = User::where('email', 'member@library.local')->firstOrFail();
    Sanctum::actingAs($member);

    $this->putJson('/api/v1/auth/preferences', [
        'email_due_soon' => false,
        'email_reservations' => true,
        'desk_table_density' => 'compact',
    ])->assertOk()
        ->assertJsonPath('data.preferences.email_due_soon', false)
        ->assertJsonPath('data.preferences.email_reservations', true)
        ->assertJsonPath('data.preferences.desk_table_density', 'compact');

    $freshMember = $member->fresh();
    $dueSoon = new DueSoonReminderNotification(new Borrowing);

    // Opted out of email_due_soon => database channel only (no mail)
    expect($dueSoon->via($freshMember))->toBe(['database']);

    // Opted back in => both mail & database
    $this->putJson('/api/v1/auth/preferences', ['email_due_soon' => true])->assertOk();
    expect($dueSoon->via($member->fresh()))->toBe(['mail', 'database']);
});

test('pending registration verification and purchase requests dispatch staff operational alerts honoring email_staff_alerts', function () {
    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@library.local')->firstOrFail();
    $librarian = User::where('email', 'librarian@library.local')->firstOrFail();
    $member = User::where('email', 'member@library.local')->firstOrFail();

    // Admin keeps email_staff_alerts=true (default); librarian opts out of alert emails
    $librarian->update([
        'preferences' => ['email_staff_alerts' => false],
    ]);

    Notification::fake();

    // 1. Public student self-registration + signed email verification triggers pending-approval alert
    $this->postJson('/api/v1/public/register', [
        'first_name' => 'Elena',
        'last_name' => 'Reyes',
        'email' => 'elena.reyes@g.edu.ph',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'contact_number' => '+639171234567',
        'address' => 'Quezon City',
    ])->assertCreated();

    $applicant = User::where('email', 'elena.reyes@g.edu.ph')->firstOrFail();
    $verifyUrl = URL::temporarySignedRoute(
        name: 'api.v1.auth.email.verify',
        expiration: now()->addHour(),
        parameters: ['id' => $applicant->id, 'hash' => sha1($applicant->email)],
        absolute: false,
    );

    $this->getJson($verifyUrl)->assertOk();

    Notification::assertSentTo(
        $admin,
        StaffOperationalAlertNotification::class,
        fn (StaffOperationalAlertNotification $n, array $channels) => $n->alertType === StaffOperationalAlertNotification::ALERT_MEMBER_PENDING_APPROVAL
            && $channels === ['database', 'mail']
            && str_contains((string) $n->toMail($admin)->actionUrl, '/admin/members')
    );

    Notification::assertSentTo(
        $librarian,
        StaffOperationalAlertNotification::class,
        fn (StaffOperationalAlertNotification $n, array $channels) => $n->alertType === StaffOperationalAlertNotification::ALERT_MEMBER_PENDING_APPROVAL
            && $channels === ['database']
            && str_contains((string) $n->toMail($librarian)->actionUrl, '/librarian/members')
    );

    // Re-verifying an already verified link must not duplicate alerts
    $this->getJson($verifyUrl)->assertOk();
    Notification::assertSentToTimes($admin, StaffOperationalAlertNotification::class, 1);

    // 2. Member purchase request submission dispatches acquisition staff alert
    Sanctum::actingAs($member);
    $this->postJson('/api/v1/purchase-requests', [
        'title' => 'Clean Architecture',
        'author' => 'Robert C. Martin',
        'isbn' => '9780134494166',
        'justification' => 'Required reference for Software Engineering capstone.',
    ])->assertCreated();

    Notification::assertSentTo(
        $admin,
        StaffOperationalAlertNotification::class,
        fn (StaffOperationalAlertNotification $n, array $channels) => $n->alertType === StaffOperationalAlertNotification::ALERT_PURCHASE_REQUEST_SUBMITTED
            && $channels === ['database', 'mail']
            && str_contains((string) $n->toMail($admin)->actionUrl, '/admin/acquisitions')
    );

    Notification::assertSentTo(
        $librarian,
        StaffOperationalAlertNotification::class,
        fn (StaffOperationalAlertNotification $n, array $channels) => $n->alertType === StaffOperationalAlertNotification::ALERT_PURCHASE_REQUEST_SUBMITTED
            && $channels === ['database']
    );
});
