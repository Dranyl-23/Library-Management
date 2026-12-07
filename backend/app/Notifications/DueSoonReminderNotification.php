<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DueSoonReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Borrowing $borrowing) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (method_exists($notifiable, 'wantsEmailNotification') && ! $notifiable->wantsEmailNotification('email_due_soon')) {
            return ['database'];
        }

        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bookTitle = $this->borrowing->copy?->book?->title ?? 'your borrowed book';
        $accession = $this->borrowing->copy?->accession_number;
        $dueDate = $this->borrowing->due_date?->format('F j, Y g:i A') ?? 'soon';

        return FolioMailMessage::make()
            ->eyebrow('Due Soon Reminder')
            ->preheader("\"{$bookTitle}\" is due on {$dueDate}.")
            ->subject("Due Soon Reminder: {$bookTitle}")
            ->greeting("Hello {$notifiable->name},")
            ->line("This is a friendly reminder that your borrowed copy of \"{$bookTitle}\" is coming due soon.")
            ->detail('Book Title', $bookTitle)
            ->detail('Copy Accession #', $accession)
            ->detail('Due Date', $dueDate)
            ->action('View My Borrowings', rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/member/borrowings')
            ->line('Please return or renew the item before the due date to avoid overdue fines.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->borrowing->copy?->book?->title ?? 'Borrowed book';

        return [
            'type' => 'loan_due_soon',
            'title' => 'Book Due Soon',
            'message' => "\"{$bookTitle}\" is due on ".($this->borrowing->due_date?->format('M j, Y') ?? 'soon').'. Return or renew it on time to avoid fines.',
            'borrowing_id' => $this->borrowing->id,
            'book_id' => $this->borrowing->copy?->book_id,
            'due_date' => $this->borrowing->due_date?->toIso8601String(),
        ];
    }
}
