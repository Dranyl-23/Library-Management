<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $signedPath = URL::temporarySignedRoute(
            name: 'api.v1.auth.email.verify',
            expiration: now()->addHours(24),
            parameters: [
                'id' => $notifiable->id,
                'hash' => sha1((string) $notifiable->email),
            ],
            absolute: false,
        );

        parse_str((string) parse_url($signedPath, PHP_URL_QUERY), $query);

        $baseUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
        $verifyUrl = $baseUrl.'/verify-email?'.http_build_query([
            'id' => $notifiable->id,
            'hash' => sha1((string) $notifiable->email),
            'expires' => $query['expires'] ?? '',
            'signature' => $query['signature'] ?? '',
        ]);

        return (new MailMessage)
            ->subject('Verify Your LibraCore Email Address')
            ->greeting("Hello {$notifiable->name},")
            ->line('Thank you for submitting a library membership application with LibraCore.')
            ->line('Please verify your email address below. Once verified, a librarian will review and approve your membership account.')
            ->action('Verify Email Address', $verifyUrl)
            ->line('This verification link will expire in 24 hours.');
    }
}
