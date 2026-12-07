<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Delivered synchronously so plaintext password reset tokens are never persisted in queue job tables.
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $baseUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
        $resetUrl = $baseUrl.'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $expireMinutes = (int) config('auth.passwords.users.expire', 60);

        return FolioMailMessage::make()
            ->eyebrow('Password Reset')
            ->preheader("Reset your Folio password — this link expires in {$expireMinutes} minutes.")
            ->subject('Folio Password Reset Request')
            ->greeting("Hello {$notifiable->name},")
            ->line('We received a request to reset the password for your Folio library account.')
            ->detail('Account Email', (string) $notifiable->getEmailForPasswordReset())
            ->detail('Link Validity', "{$expireMinutes} minutes")
            ->action('Reset Password', $resetUrl)
            ->callout(
                'Security Note',
                'If you did not request a password reset, you can safely ignore this email — your password will remain unchanged.'
            );
    }
}
