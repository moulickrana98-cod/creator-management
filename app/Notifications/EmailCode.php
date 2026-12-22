<?php

namespace App\Notifications;

use App\Services\EmailVerification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailCode extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your confirmation code')
            ->greeting('Confirm your email')
            ->line('Enter this code to finish creating your account:')
            ->line("**{$this->code}**")
            ->line('It works for '.EmailVerification::MINUTES.' minutes. Never share it with anyone.')
            ->line('If you did not create an account, ignore this email.');
    }
}
