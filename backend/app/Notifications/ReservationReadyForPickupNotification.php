<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationReadyForPickupNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Reservation $reservation)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'wantsEmailNotification') && ! $notifiable->wantsEmailNotification('email_reservations')) {
            return ['database'];
        }

        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bookTitle = $this->reservation->book?->title ?? 'your reserved book';
        $accession = $this->reservation->fulfilledCopy?->accession_number;
        $expiresAt = $this->reservation->expires_at?->toDayDateTimeString();
        $reservationsUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/member/reservations';

        return FolioMailMessage::make()
            ->success()
            ->eyebrow('Ready for Pickup')
            ->preheader("Your reserved copy of \"{$bookTitle}\" is ready at the circulation desk.")
            ->subject("Book Ready for Pickup: {$bookTitle}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A physical copy of \"{$bookTitle}\" is now held and ready for pickup at the library circulation desk.")
            ->detail('Book Title', $bookTitle)
            ->detail('Reserved Copy Accession #', $accession)
            ->detail('Pickup Hold Expires', $expiresAt)
            ->action('View My Reservations', $reservationsUrl)
            ->line('Please collect this item before the hold expires, after which it will automatically be released to the next member in queue.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->reservation->book?->title ?? 'Reserved Book';

        return [
            'category' => 'reservation_ready',
            'title' => 'Reservation Ready for Pickup',
            'message' => "\"{$bookTitle}\" is ready for pickup at the circulation desk.",
            'reservation_id' => $this->reservation->id,
            'book_id' => $this->reservation->book_id,
            'copy_id' => $this->reservation->fulfilled_copy_id,
            'expires_at' => $this->reservation->expires_at?->toIso8601String(),
        ];
    }
}
