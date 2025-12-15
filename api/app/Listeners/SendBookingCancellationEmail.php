<?php

namespace App\Listeners;

use App\Events\BookingCancelled;
use App\Mail\BookingCancellation;
use App\Models\Notification;
use Illuminate\Support\Facades\Mail;

class SendBookingCancellationEmail
{
    public function handle(BookingCancelled $event): void
    {
        Mail::queue(new BookingCancellation($event->booking));

        Notification::create([
            'user_id' => $event->booking->user_id,
            'type' => 'booking.cancelled',
            'title' => 'Booking Cancelled',
            'message' => 'Your booking ' . $event->booking->reservation_code . ' has been cancelled.',
            'related_entity_type' => 'Booking',
            'related_entity_id' => $event->booking->id,
            'status' => 'unread',
        ]);
    }
}
