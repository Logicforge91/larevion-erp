<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('You are invited to '.config('app.name', 'Larevion'))->line('An administrator invited you to create an account.')->action('Accept invitation', url('/invitations/accept?token='.$this->token))->line('Invitation token: '.$this->token)->line('This invitation expires in seven days.');
    }
}
