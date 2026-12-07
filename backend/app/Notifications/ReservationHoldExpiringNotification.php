<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationHoldExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Reservation $reservation) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'wantsEmailNotification') && ! $notifiable->wantsEmailNotification('email_reservations')) {
            return ['database'];
        }

        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bookTitle = $this->reservation->book?->title ?? 'your reserved book';
        $accession = $this->reservation->fulfilledCopy?->accession_number;
        $expiresAt = $this->reservation->expires_at?->format('F j, Y g:i A') ?? 'soon';

        return FolioMailMessage::make()
            ->error()
            ->eyebrow('Hold Expiring Soon')
            ->preheader("Your pickup hold for \"{$bookTitle}\" expires on {$expiresAt}.")
            ->subject("Pickup Hold Expiring Soon: {$bookTitle}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your reserved copy of \"{$bookTitle}\" is still waiting at the circulation desk and your pickup hold is about to expire.")
            ->detail('Book Title', $bookTitle)
            ->detail('Copy Accession #', $accession)
            ->detail('Hold Expires', $expiresAt)
            ->action('View My Reservations', rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/member/reservations')
            ->line('Unclaimed holds are automatically released to the next member in queue.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->reservation->book?->title ?? 'Reserved book';

        return [
            'type' => 'reservation_hold_expiring',
            'title' => 'Reservation Hold Expiring Soon',
            'message' => "Pickup hold for \"{$bookTitle}\" expires on ".($this->reservation->expires_at?->format('M j, Y g:i A') ?? 'soon').'.',
            'reservation_id' => $this->reservation->id,
            'book_id' => $this->reservation->book_id,
            'expires_at' => $this->reservation->expires_at?->toIso8601String(),
        ];
    }
}
