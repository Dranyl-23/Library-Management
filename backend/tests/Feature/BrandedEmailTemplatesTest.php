<?php

use App\Enums\PurchaseRequestStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\DueSoonReminderNotification;
use App\Notifications\MembershipApprovedNotification;
use App\Notifications\MembershipRejectedNotification;
use App\Notifications\OverdueLoanReminderNotification;
use App\Notifications\PurchaseRequestStatusNotification;
use App\Notifications\ReservationHoldExpiringNotification;
use App\Notifications\ReservationReadyForPickupNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\StaffOperationalAlertNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;

function renderNotificationEmail(MailMessage $message): array
{
    /** @var Markdown $markdown */
    $markdown = app(Markdown::class);
    $template = $message->markdown ?? 'notifications::email';
    $data = $message->data();

    $html = (string) $markdown->theme($message->theme ?: $markdown->getTheme())->render($template, $data);
    $text = (string) $markdown->renderText($template, $data);

    return [$html, $text];
}

test('all outgoing notifications render consistently with Folio editorial branding in HTML and plain text', function () {
    expect(config('mail.markdown.theme'))->toBe('folio');

    $user = new User([
        'name' => 'Alfie Lynard Polacas',
        'email' => 'alfie@g.edu.ph',
    ]);
    $user->id = 7;

    $member = new Member([
        'member_number' => 'MBR-2026-0042',
        'first_name' => 'Alfie Lynard',
        'last_name' => 'Polacas',
    ]);
    $member->id = 7;

    $book = new Book(['title' => 'Designing Data-Intensive Applications']);
    $copy = new BookCopy(['accession_number' => 'ACC-2026-0088']);
    $copy->setRelation('book', $book);

    $borrowing = new Borrowing(['due_date' => now()->addDays(2)]);
    $borrowing->setRelation('copy', $copy);

    $reservation = new Reservation(['expires_at' => now()->addHours(24)]);
    $reservation->setRelation('book', $book);
    $reservation->setRelation('fulfilledCopy', $copy);

    $approvedRequest = new PurchaseRequest([
        'title' => 'Clean Code',
        'status' => PurchaseRequestStatus::Approved,
        'review_notes' => 'Scheduled for next semester acquisition batch.',
    ]);

    $rejectedRequest = new PurchaseRequest([
        'title' => 'Out-of-Print Monograph',
        'status' => PurchaseRequestStatus::Rejected,
        'review_notes' => 'Already covered by an equivalent edition in the catalog.',
    ]);

    $cases = [
        ['VerifyEmail (registration)', (new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_REGISTRATION))->toMail($user), 'Email Verification', 'Verify Email Address', '/verify-email?'],
        ['VerifyEmail (account created)', (new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_ACCOUNT_CREATED))->toMail($user), 'Account Activation', 'Verify Email Address', '/verify-email?'],
        ['VerifyEmail (email change)', (new VerifyEmailNotification(VerifyEmailNotification::CONTEXT_EMAIL_CHANGE))->toMail($user), 'Security Update', 'Verify Email Address', '/verify-email?'],
        ['ResetPassword', (new ResetPasswordNotification('tok-abc-123'))->toMail($user), 'Password Reset', 'Reset Password', '/reset-password?'],
        ['MembershipApproved', (new MembershipApprovedNotification($member))->toMail($user), 'Membership Approved', 'Sign In to Member Portal', '/login'],
        ['MembershipRejected', (new MembershipRejectedNotification($member, 'Incomplete student ID scan.'))->toMail($user), 'Application Update', 'View Policies & Contact Info', '/policies'],
        ['DueSoonReminder', (new DueSoonReminderNotification($borrowing))->toMail($user), 'Due Soon Reminder', 'View My Borrowings', '/member/borrowings'],
        ['OverdueLoanReminder', (new OverdueLoanReminderNotification($borrowing))->toMail($user), 'Overdue Notice', 'View My Borrowings', '/member/borrowings'],
        ['ReservationReadyForPickup', (new ReservationReadyForPickupNotification($reservation))->toMail($user), 'Ready for Pickup', 'View My Reservations', '/member/reservations'],
        ['ReservationHoldExpiring', (new ReservationHoldExpiringNotification($reservation))->toMail($user), 'Hold Expiring Soon', 'View My Reservations', '/member/reservations'],
        ['PurchaseRequestStatus (approved)', (new PurchaseRequestStatusNotification($approvedRequest))->toMail($user), 'Acquisition Update', 'View Purchase Requests', '/member/requests'],
        ['PurchaseRequestStatus (rejected)', (new PurchaseRequestStatusNotification($rejectedRequest))->toMail($user), 'Acquisition Update', 'View Purchase Requests', '/member/requests'],
        ['StaffOperationalAlert (member pending)', StaffOperationalAlertNotification::memberReadyForApproval($user, $member)->toMail($user), 'Pending Approval', 'Review Pending Members', '/librarian/members'],
        ['StaffOperationalAlert (purchase request)', StaffOperationalAlertNotification::purchaseRequestSubmitted($approvedRequest, $user)->toMail($user), 'New Acquisition Request', 'Review Purchase Requests', '/librarian/acquisitions'],
        ['Default MailMessage fallback', (new MailMessage)->greeting('Hello Reader,')->line('Generic notice test.')->action('Open Portal', 'https://library.chainbudget.cc/login'), 'Library Notice', 'Open Portal', 'https://library.chainbudget.cc/login'],
    ];

    foreach ($cases as [$label, $mailMessage, $expectedEyebrow, $expectedActionText, $expectedUrlFragment]) {
        [$html, $text] = renderNotificationEmail($mailMessage);

        // Branded HTML checks (inlined Folio palette, structure, links, and zero Markdown code-block leaks)
        expect($html, "{$label}: HTML missing deep forest header")->toContain('#122020')
            ->and($html, "{$label}: HTML missing lime accent")->toContain('#9efc65')
            ->and($html, "{$label}: HTML missing warm surface background")->toContain('#f5f5f5')
            ->and($html, "{$label}: HTML missing Folio header")->toContain('Library Portal')
            ->and($html, "{$label}: HTML missing eyebrow '{$expectedEyebrow}'")->toContain($expectedEyebrow)
            ->and($html, "{$label}: HTML missing CTA '{$expectedActionText}'")->toContain(e($expectedActionText))
            ->and($html, "{$label}: HTML missing action URL fragment")->toContain($expectedUrlFragment)
            ->and($html, "{$label}: HTML missing footer catalog link")->toContain('Browse Catalog')
            ->and($html, "{$label}: HTML leaked accidental Markdown code block")->not->toContain('<pre>')
            ->and($html, "{$label}: HTML leaked Laravel default branding")->not->toContain('laravel.com/img/notification-logo');

        // Plain-text fallback checks
        expect($text, "{$label}: plain text missing eyebrow")->toContain(strtoupper($expectedEyebrow))
            ->and($text, "{$label}: plain text missing CTA")->toContain($expectedActionText)
            ->and($text, "{$label}: plain text missing URL fragment")->toContain($expectedUrlFragment)
            ->and($text, "{$label}: plain text contains raw HTML tags")->not->toContain('<table');
    }
});
