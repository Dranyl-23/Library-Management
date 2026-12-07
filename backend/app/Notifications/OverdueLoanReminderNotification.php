<?php

namespace App\Notifications;

use App\Mail\FolioMailMessage;
use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OverdueLoanReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Borrowing $borrowing)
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
        $bookTitle = $this->borrowing->copy?->book?->title ?? 'borrowed book';
        $accession = $this->borrowing->copy?->accession_number;
        $dueDate = $this->borrowing->due_date?->toDayDateTimeString();
        $borrowingsUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/member/borrowings';

        return FolioMailMessage::make()
            ->error()
            ->eyebrow('Overdue Notice')
            ->preheader("Your loan for \"{$bookTitle}\" is overdue — please return it promptly.")
            ->subject("Overdue Loan Reminder: {$bookTitle}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your loan for \"{$bookTitle}\" is past its due date and is now marked overdue.")
            ->detail('Book Title', $bookTitle)
            ->detail('Copy Accession #', $accession)
            ->detail('Original Due Date', $dueDate)
            ->action('View My Borrowings', $borrowingsUrl)
            ->line('Please return the book promptly to avoid accruing additional overdue fines.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->borrowing->copy?->book?->title ?? 'Borrowed Book';

        return [
            'category' => 'loan_overdue',
            'title' => 'Overdue Book Reminder',
            'message' => "\"{$bookTitle}\" is past its due date. Please return it to the library.",
            'borrowing_id' => $this->borrowing->id,
            'copy_id' => $this->borrowing->copy_id,
            'due_date' => $this->borrowing->due_date?->toIso8601String(),
        ];
    }
}
