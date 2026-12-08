<?php

namespace App\Notifications;

use App\Enums\PurchaseRequestStatus;
use App\Enums\RoleSlug;
use App\Mail\FolioMailMessage;
use App\Models\PurchaseRequest;
use App\Models\User;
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
        if (method_exists($notifiable, 'wantsEmailNotification') && ! $notifiable->wantsEmailNotification('email_purchase_requests')) {
            return ['database'];
        }

        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = $this->purchaseRequest->status;
        $statusLabel = ucfirst($status->value);

        $mail = FolioMailMessage::make()
            ->eyebrow('Acquisition Update')
            ->preheader("Your purchase request for \"{$this->purchaseRequest->title}\" is now {$statusLabel}.")
            ->subject("Purchase Request {$statusLabel}: {$this->purchaseRequest->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your book purchase request for \"{$this->purchaseRequest->title}\" has been updated.")
            ->detail('Requested Title', $this->purchaseRequest->title)
            ->detail('Current Status', $statusLabel);

        if (in_array($status, [PurchaseRequestStatus::Approved, PurchaseRequestStatus::Ordered, PurchaseRequestStatus::Received], true)) {
            $mail->success();
        } elseif ($status === PurchaseRequestStatus::Rejected) {
            $mail->error();
        }

        if ($this->purchaseRequest->review_notes) {
            $mail->callout('Library Notes', $this->purchaseRequest->review_notes);
        }

        $portalPath = '/member/requests';
        if ($notifiable instanceof User) {
            $roleSlug = $notifiable->relationLoaded('role')
                ? $notifiable->role?->slug
                : ($notifiable->exists ? $notifiable->role()->value('slug') : null);

            if ($roleSlug === RoleSlug::Admin->value) {
                $portalPath = '/admin/acquisitions';
            } elseif ($roleSlug !== null && $roleSlug !== RoleSlug::Member->value) {
                $portalPath = '/librarian/acquisitions';
            }
        }

        return $mail->action(
            'View Purchase Requests',
            rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').$portalPath
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $statusLabel = ucfirst($this->purchaseRequest->status->value);

        return [
            'category' => 'purchase_request_updated',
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
