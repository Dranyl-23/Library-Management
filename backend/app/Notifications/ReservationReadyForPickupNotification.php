<?php

namespace App\Notifications;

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
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bookTitle = $this->reservation->book?->title ?? 'your reserved book';
        $accession = $this->reservation->fulfilledCopy?->accession_number;
        $expiresAt = $this->reservation->expires_at?->toDayDateTimeString();

        $mail = (new MailMessage)
            ->subject("Book Ready for Pickup: {$bookTitle}")
            ->greeting("Hello {$notifiable->name},")
            ->line("A physical copy of \"{$bookTitle}\" is now held and ready for pickup at the library circulation desk.");

        if ($accession) {
            $mail->line("Reserved Copy Accession #: {$accession}");
        }

        if ($expiresAt) {
            $mail->line("Please collect this book before {$expiresAt}, after which the hold will automatically expire.");
        }

        return $mail->line('Thank you for using LibraCore.');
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
