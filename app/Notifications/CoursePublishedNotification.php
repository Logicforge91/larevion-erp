<?php

namespace App\Notifications;

use App\Models\Course;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CoursePublishedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Course $course) {}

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
            ->subject('New course available: '.$this->course->title)
            ->line('A new course is now available in your school learning portal.')
            ->action('Open learning portal', route('student.screen', ['screen' => 'courses']));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'course_id' => $this->course->getKey(),
            'course_title' => $this->course->title,
        ];
    }
}
