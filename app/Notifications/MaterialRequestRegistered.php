<?php

namespace App\Notifications;

use App\Models\MaterialRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaterialRequestRegistered extends Notification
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
            ->subject('Material is now registered in SAP')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The material below has been created in SAP, so the registration is complete.')
            ->line('Description: '.$this->material->description)
            ->line('Short text: '.$this->material->short_text)
            ->line('Material ID: '.$this->material->material_id)
            ->line('SAP code: '.$this->material->sap_code)
            ->line('Registered by: '.($this->material->approver?->name ?? 'IT'))
            ->action('Open the material form', route('dashboard'));
    }
}
