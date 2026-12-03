<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(
        public string $token,
        public string $email,
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $this->email,
        ]);

        return (new MailMessage)
            ->subject('Reset your Material Registration password')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('We received a request to reset the password for your Material Registration account.')
            ->action('Choose a new password', $url)
            ->line('This link can be used once and expires in 60 minutes.')
            ->line('If you did not ask for a new password, you can ignore this email and your current password will keep working.');
    }
}
