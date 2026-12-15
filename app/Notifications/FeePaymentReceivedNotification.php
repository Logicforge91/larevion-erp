<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FeePaymentReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public readonly Payment $payment)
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
        $invoice = $this->payment->invoice;
        $student = $this->payment->student;

        $message = (new MailMessage)
            ->subject('Fee payment received: '.$this->payment->payment_number)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A fee payment for '.$student?->full_name.' has been recorded.')
            ->line('Amount paid: '.$this->payment->currency.' '.Money::fromMinor((int) $this->payment->amount_minor))
            ->line('Receipt: '.$this->payment->receipt?->receipt_number);
        if ($invoice) {
            $message->line('Invoice: '.$invoice->invoice_number);
        }

        return $message->action('View fee account', route('parent.screen', ['screen' => 'fees']));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'payment_id' => $this->payment->getKey(),
            'payment_number' => $this->payment->payment_number,
            'fee_invoice_id' => $this->payment->fee_invoice_id,
            'amount' => Money::fromMinor((int) $this->payment->amount_minor),
            'currency' => $this->payment->currency,
        ];
    }
}
