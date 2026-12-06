<?php

namespace App\Notifications;

use App\Models\PurchaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PurchaseRequestStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PurchaseRequest $purchaseRequest) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $statusLabel = ucfirst($this->purchaseRequest->status->value);

        $mail = (new MailMessage)
            ->subject("Purchase Request {$statusLabel}: {$this->purchaseRequest->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your book purchase request for \"{$this->purchaseRequest->title}\" has been updated to: {$statusLabel}.");

        if ($this->purchaseRequest->review_notes) {
            $mail->line("Library Notes: {$this->purchaseRequest->review_notes}");
        }

        return $mail->action(
            'View Purchase Requests',
            rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/member/requests'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $statusLabel = ucfirst($this->purchaseRequest->status->value);

        return [
            'type' => 'purchase_request_updated',
            'title' => "Purchase Request {$statusLabel}",
            'message' => "Your request for \"{$this->purchaseRequest->title}\" is now {$statusLabel}."
                .($this->purchaseRequest->review_notes ? " Notes: {$this->purchaseRequest->review_notes}" : ''),
            'purchase_request_id' => $this->purchaseRequest->id,
            'status' => $this->purchaseRequest->status->value,
            'created_book_id' => $this->purchaseRequest->created_book_id,
        ];
    }
}
