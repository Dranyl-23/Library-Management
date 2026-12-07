<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent synchronously from Admin System Settings so administrators can verify
 * mail transport configuration and the branded Folio email template immediately.
 */
class SystemTestEmailNotification extends Notification
{
    public function __construct(
        public string $triggeredByName,
        public string $mailerDriver,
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
        $settingsUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/admin/settings';

        return FolioMailMessage::make()
            ->success()
            ->eyebrow('System Diagnostic')
            ->preheader('Your Folio mail transport and branded email template are working properly.')
            ->subject('Folio Mail Delivery Test — Configuration Verified')
            ->greeting('Mail Delivery Confirmed!')
            ->line('This diagnostic message confirms that Folio can successfully render and deliver branded transactional emails through your configured mail provider.')
            ->detail('Triggered By', $this->triggeredByName)
            ->detail('Active Mail Driver', strtoupper($this->mailerDriver))
            ->detail('Sent At (UTC)', now()->format('F j, Y g:i:s A'))
            ->action('Return to System Settings', $settingsUrl)
            ->line('All outgoing member verification, password reset, circulation, and reservation emails use this exact branded template.');
    }
}
