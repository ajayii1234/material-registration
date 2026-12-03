<?php

namespace App\Notifications;

use App\Models\MaterialRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaterialRequestAwaitingSap extends Notification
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
            ->subject('Material form fully approved — ready to register in SAP')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Both approvers have approved a material registration form. Register it in SAP and enter the material ID and SAP code.')
            ->line('Description: '.$this->material->description)
            ->line('Short text: '.$this->material->short_text)
            ->line('Prepared by: '.$this->material->preparer->name)
            ->action('Open SAP registration', route('registration.show', $this->material))
            ->line('Sign in with your IT account if you are asked for a password.');
    }
}
