<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MagicLoginLink extends Notification
{
    public function __construct(public string $url, public int $minutes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your '.config('app.name').' sign-in link')
            ->line('Tap the button below to sign in. No password needed.')
            ->action('Sign in', $this->url)
            ->line("The link works once and expires in {$this->minutes} minutes.")
            ->line('If you didn’t ask for this, you can ignore this email.');
    }
}
