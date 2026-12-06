<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Sent synchronously (not queued) so account activation & email verification links
 * arrive immediately without relying on a background queue worker.
 */
class VerifyEmailNotification extends Notification
{
    public const CONTEXT_REGISTRATION = 'registration';

    public const CONTEXT_ACCOUNT_CREATED = 'account_created';

    public const CONTEXT_EMAIL_CHANGE = 'email_change';

    public function __construct(
        public string $context = self::CONTEXT_REGISTRATION,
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

        [$subject, $introLine, $detailLine] = match ($this->context) {
            self::CONTEXT_EMAIL_CHANGE => [
                'Confirm Your New Folio Email Address',
                'The email address associated with your Folio account was recently updated.',
                'Please confirm your new email address below so you can continue signing in to your account.',
            ],
            self::CONTEXT_ACCOUNT_CREATED => [
                'Verify Your Folio Account Email',
                'A Folio library account has been created for you.',
                'Please verify your email address below to activate sign-in access to your account.',
            ],
            default => [
                'Verify Your Folio Email Address',
                'Thank you for submitting a library membership application with Folio.',
                'Please verify your email address below. Once verified, a librarian will review and approve your membership account.',
            ],
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->name},")
            ->line($introLine)
            ->line($detailLine)
            ->action('Verify Email Address', $verifyUrl)
            ->line('This verification link will expire in 24 hours.');
    }
}
