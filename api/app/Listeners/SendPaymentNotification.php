<?php

namespace App\Listeners;

use App\Events\PaymentProcessed;
use App\Models\Notification;

class SendPaymentNotification
{
    public function handle(PaymentProcessed $event): void
    {
        Notification::create([
            'user_id' => $event->payment->user_id,
            'type' => 'payment.processed',
            'title' => 'Payment Received',
            'message' => 'Payment of ' . $event->payment->amount . ' has been processed.',
            'related_entity_type' => 'Payment',
            'related_entity_id' => $event->payment->id,
            'status' => 'unread',
        ]);
    }
}
