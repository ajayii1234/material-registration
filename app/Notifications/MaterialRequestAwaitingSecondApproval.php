<?php

namespace App\Notifications;

use App\Models\MaterialRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaterialRequestAwaitingSecondApproval extends Notification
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
            ->subject('Material form has the first approval and needs your second approval')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A material registration form has been approved once and now needs your second approval.')
            ->line('Description: '.$this->material->description)
            ->line('Short text: '.$this->material->short_text)
            ->line('First approved by: '.($this->material->firstApprover?->name ?? 'Approver 1'))
            ->action('Review the form', route('approvals.show', $this->material))
            ->line('Sign in with your approver 2 account if you are asked for a password.');
    }
}
