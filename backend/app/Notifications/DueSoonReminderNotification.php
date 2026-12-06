<?php

namespace App\Notifications;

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
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $bookTitle = $this->borrowing->copy?->book?->title ?? 'your borrowed book';
        $dueDate = $this->borrowing->due_date?->format('F j, Y g:i A') ?? 'soon';

        return (new MailMessage)
            ->subject("Due Soon Reminder: {$bookTitle}")
            ->greeting("Hello {$notifiable->name},")
            ->line("This is a friendly reminder that \"{$bookTitle}\" is due on {$dueDate}.")
            ->line('Please return or renew the item before the due date to avoid overdue fines.')
            ->action('View My Borrowings', rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/member/borrowings');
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
