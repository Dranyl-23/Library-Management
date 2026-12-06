<?php

namespace App\Notifications;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Member $member) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $loginUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/').'/login';

        return (new MailMessage)
            ->subject('Your LibraCore Membership Has Been Approved')
            ->greeting("Welcome, {$this->member->full_name}!")
            ->line("Your library membership application has been approved. Your member number is {$this->member->member_number}.")
            ->action('Sign In to Member Portal', $loginUrl)
            ->line('You may now browse the catalog, place reservations, and borrow books.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'membership_approved',
            'title' => 'Membership Approved',
            'message' => "Welcome to LibraCore! Your membership ({$this->member->member_number}) is now active.",
            'member_id' => $this->member->id,
            'member_number' => $this->member->member_number,
        ];
    }
}
