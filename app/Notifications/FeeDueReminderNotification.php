<?php

namespace App\Notifications;

use App\Models\FeeInvoice;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FeeDueReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly FeeInvoice $invoice)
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
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $outstanding = Money::fromMinor(max(0, Money::toMinor($this->invoice->total) - Money::toMinor($this->invoice->amount_paid)));

        return (new MailMessage)
            ->subject('Fee payment reminder: '.$this->invoice->invoice_number)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A fee balance is due for '.$this->invoice->student?->full_name.'.')
            ->line('Outstanding balance: '.$this->invoice->currency.' '.$outstanding)
            ->line('Due date: '.$this->invoice->due_date?->toFormattedDateString())
            ->action('Review fee invoice', route('parent.screen', ['screen' => 'fees']));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->getKey(),
            'invoice_number' => $this->invoice->invoice_number,
            'outstanding' => Money::fromMinor(max(0, Money::toMinor($this->invoice->total) - Money::toMinor($this->invoice->amount_paid))),
        ];
    }
}
