<?php

namespace App\Notifications;

use App\Enums\RoleSlug;
use App\Mail\FolioMailMessage;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffOperationalAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const ALERT_MEMBER_PENDING_APPROVAL = 'member_pending_approval';

    public const ALERT_PURCHASE_REQUEST_SUBMITTED = 'purchase_request_submitted';

    /**
     * @param  array<string, string>  $details
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $alertType,
        public string $title,
        public string $message,
        public string $eyebrow,
        public string $actionLabel,
        public string $staffRouteSuffix,
        public array $details = [],
        public array $meta = [],
    ) {}

    public static function memberReadyForApproval(User $applicant, ?Member $member = null): self
    {
        $displayName = trim((string) ($member?->full_name ?: $applicant->name));
        $details = [
            'Applicant' => $displayName,
            'Email' => $applicant->email,
        ];

        if ($member?->member_number) {
            $details['Member Number'] = $member->member_number;
        }

        $details['Status'] = 'Email Verified · Pending Approval';

        return new self(
            alertType: self::ALERT_MEMBER_PENDING_APPROVAL,
            title: 'New Member Ready for Approval',
            message: "{$displayName} ({$applicant->email}) verified their email address and is ready for membership approval.",
            eyebrow: 'Pending Approval',
            actionLabel: 'Review Pending Members',
            staffRouteSuffix: 'members',
            details: $details,
            meta: [
                'applicant_user_id' => $applicant->id,
                'member_id' => $member?->id,
                'member_number' => $member?->member_number,
            ],
        );
    }

    public static function purchaseRequestSubmitted(PurchaseRequest $purchaseRequest, User $requester): self
    {
        $details = [
            'Requested Title' => $purchaseRequest->title,
        ];

        if ($purchaseRequest->author) {
            $details['Author'] = $purchaseRequest->author;
        }

        if ($purchaseRequest->isbn) {
            $details['ISBN'] = $purchaseRequest->isbn;
        }

        if ($purchaseRequest->estimated_price !== null) {
            $details['Estimated Price'] = (string) $purchaseRequest->estimated_price;
        }

        $details['Requested By'] = "{$requester->name} ({$requester->email})";

        return new self(
            alertType: self::ALERT_PURCHASE_REQUEST_SUBMITTED,
            title: 'New Purchase Request Submitted',
            message: "{$requester->name} submitted an acquisition request for \"{$purchaseRequest->title}\".",
            eyebrow: 'New Acquisition Request',
            actionLabel: 'Review Purchase Requests',
            staffRouteSuffix: 'acquisitions',
            details: $details,
            meta: [
                'purchase_request_id' => $purchaseRequest->id,
                'requested_by_user_id' => $requester->id,
                'book_title' => $purchaseRequest->title,
            ],
        );
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable instanceof User && $notifiable->wantsEmailNotification('email_staff_alerts')) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $baseUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
        $isAdmin = $notifiable instanceof User
            && ($notifiable->relationLoaded('role')
                ? $notifiable->role?->slug === RoleSlug::Admin->value
                : ($notifiable->exists && $notifiable->isAdmin()));
        $portalPrefix = $isAdmin ? '/admin/' : '/librarian/';
        $actionUrl = $baseUrl.$portalPrefix.ltrim($this->staffRouteSuffix, '/');
        $recipientName = ($notifiable instanceof User && $notifiable->name) ? $notifiable->name : 'Library Staff';

        $mail = FolioMailMessage::make()
            ->eyebrow($this->eyebrow)
            ->preheader($this->message)
            ->subject("[Folio Staff Alert] {$this->title}")
            ->greeting("Hello {$recipientName},")
            ->line($this->message);

        foreach ($this->details as $label => $value) {
            $mail->detail($label, $value);
        }

        return $mail
            ->action($this->actionLabel, $actionUrl)
            ->line('You received this email because Staff Operational Alerts are enabled in your Account Settings.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return array_merge($this->meta, [
            'category' => $this->alertType,
            'title' => $this->title,
            'message' => $this->message,
        ]);
    }
}
