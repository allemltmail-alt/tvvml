<?php

namespace App\Listeners;

use App\Events\BookingCreated;
use App\Mail\BookingConfirmation;
use App\Models\Notification;
use Illuminate\Support\Facades\Mail;

class SendBookingConfirmationEmail
{
    public function handle(BookingCreated $event): void
    {
        Mail::queue(new BookingConfirmation($event->booking));

        Notification::create([
            'user_id' => $event->booking->user_id,
            'type' => 'booking.created',
            'title' => 'Booking Created',
            'message' => 'Your booking ' . $event->booking->reservation_code . ' has been created.',
            'related_entity_type' => 'Booking',
            'related_entity_id' => $event->booking->id,
            'status' => 'unread',
        ]);
    }
}
