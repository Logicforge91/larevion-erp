<?php

namespace App\Notifications;

use App\Models\ApprovalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly ApprovalRequest $approvalRequest, public readonly string $event)
    {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->approvalRequest->loadMissing(['workflow', 'currentStage', 'subject']);
        $subject = class_basename((string) $this->approvalRequest->subject_type).' #'.$this->approvalRequest->subject_id;
        $title = match ($this->event) {
            'submitted' => 'Approval request requires your review',
            'stage_changed' => 'Approval request moved to your stage',
            'approved' => 'Approval request completed',
            'rejected' => 'Approval request rejected',
            'returned' => 'Approval request returned for correction',
            'cancelled' => 'Approval request cancelled',
            default => 'Approval request update',
        };

        $mail = (new MailMessage)
            ->subject($title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($subject.' is part of the '.$this->approvalRequest->workflow?->name.' workflow.')
            ->line('Current status: '.ucfirst($this->approvalRequest->status).'.');
        if ($this->approvalRequest->currentStage) {
            $mail->line('Current stage: '.$this->approvalRequest->currentStage->name.'.');
        }

        return $mail->action('Open approvals', route('approval-requests.index'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'approval_request_id' => $this->approvalRequest->getKey(),
            'workflow_id' => $this->approvalRequest->approval_workflow_id,
            'module' => data_get($this->approvalRequest->context, 'module'),
            'status' => $this->approvalRequest->status,
            'event' => $this->event,
        ];
    }
}
