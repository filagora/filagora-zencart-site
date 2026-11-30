<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an account's old address that the account now has another. It says nothing the member
 * typed, so nothing of theirs reaches the mail.
 */
class EmailAddressChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = ['site' => (string) config('app.name')];

        return (new MailMessage)
            ->subject(__('notifications.account.email_changed.subject', $replace))
            ->line(__('notifications.account.email_changed.intro', $replace))
            ->line(__('notifications.account.email_changed.warning'))
            ->action(__('notifications.account.email_changed.action'), route('home'));
    }
}
