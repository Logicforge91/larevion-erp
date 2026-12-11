<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentAbsenceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $studentName, public string $attendanceDate, public int $notificationLogId)
    {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Student absence notification')
            ->line($this->studentName.' has been marked absent on '.$this->attendanceDate.'.')
            ->line('Please contact the school if you believe this is incorrect.');
    }
}
