<?php

namespace App\Notifications;

use App\Models\MaterialRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaterialRequestSubmitted extends Notification
{
    public function __construct(public MaterialRequest $material)
    {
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
        return (new MailMessage)
            ->subject('New material form needs your first approval')
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->material->preparer->name.' submitted a material registration form that needs your first approval.')
            ->line('Description: '.$this->material->description)
            ->line('Short text: '.$this->material->short_text)
            ->action('Review the form', route('approvals.show', $this->material))
            ->line('Sign in with your approver 1 account if you are asked for a password.');
    }
}
