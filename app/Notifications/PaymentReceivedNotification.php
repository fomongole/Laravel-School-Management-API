<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(private Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail']; // Multi-channel: in-app + email
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'payment_received',
            'message' => "Payment of {$this->payment->amount} received for invoice {$this->payment->invoice->invoice_no}.",
            'payment_id' => $this->payment->id,
            'invoice_id' => $this->payment->invoice_id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Payment Received')
            ->greeting("Hello {$notifiable->name},")
            ->line("We've received your payment of {$this->payment->amount}.")
            ->line("Invoice: {$this->payment->invoice->invoice_no}")
            ->line("Reference: {$this->payment->reference}")
            ->action('View Invoice', url("/api/invoices/{$this->payment->invoice_id}"))
            ->line('Thank you!');
    }
}