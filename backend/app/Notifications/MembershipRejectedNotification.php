<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Member $member,
        public ?string $reason = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $policiesUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/policies';

        $mail = FolioMailMessage::make()
            ->error()
            ->eyebrow('Application Update')
            ->preheader('An update regarding your Folio library membership application.')
            ->subject('Update on Your Folio Membership Application')
            ->greeting("Hello {$this->member->full_name},")
            ->line('We regret to inform you that your library membership application was not approved at this time.');

        if ($this->reason) {
            $mail->callout('Notes from the Library Desk', $this->reason);
        }

        return $mail
            ->action('View Policies & Contact Info', $policiesUrl)
            ->line('Please contact the circulation desk if you believe this was in error or need further assistance.');
    }
}
