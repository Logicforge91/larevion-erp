<?php

namespace App\Notifications;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentWorkflowNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly Assignment $assignment,
        public readonly string $status,
        public readonly ?AssignmentSubmission $submission = null,
    ) {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = match ($this->status) {
            'published' => (new MailMessage)
                ->subject('New homework assigned: '.$this->assignment->title)
                ->line('New homework has been published for '.$this->assignment->academicClass?->name.'.')
                ->line('Due: '.$this->assignment->due_at?->toDayDateTimeString().'.'),
            'submitted' => (new MailMessage)
                ->subject('Homework submitted: '.$this->assignment->title)
                ->line(($this->submission?->student?->full_name ?? 'A student').' submitted homework for review.'),
            'completed' => (new MailMessage)
                ->subject('Homework feedback available: '.$this->assignment->title)
                ->line('Evaluated homework is now available for '.$this->submission?->student?->full_name.'.')
                ->line('Marks: '.($this->submission?->evaluation?->marks ?? '—')),
            default => (new MailMessage)->subject('Homework update: '.$this->assignment->title),
        };

        return $message->line('Please open the school portal for the full assignment details.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'assignment_id' => $this->assignment->getKey(),
            'assignment_title' => $this->assignment->title,
            'status' => $this->status,
            'submission_id' => $this->submission?->getKey(),
        ];
    }
}
