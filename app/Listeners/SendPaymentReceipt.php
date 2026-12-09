<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PaymentReceived;
use App\Notifications\PaymentReceivedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendPaymentReceipt implements ShouldQueue
{
    // Queued: the API responds instantly, notification runs in background
    public function handle(PaymentReceived $event): void
    {
        $student = $event->payment->invoice->student;

        if ($student) {
            $student->notify(new PaymentReceivedNotification($event->payment));
        }
    }
}
