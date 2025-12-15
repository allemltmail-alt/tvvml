<?php

namespace App\Providers;

use App\Events\BookingCreated;
use App\Events\BookingCancelled;
use App\Events\PaymentProcessed;
use App\Listeners\SendBookingConfirmationEmail;
use App\Listeners\SendBookingCancellationEmail;
use App\Listeners\SendPaymentNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        BookingCreated::class => [
            SendBookingConfirmationEmail::class,
        ],
        BookingCancelled::class => [
            SendBookingCancellationEmail::class,
        ],
        PaymentProcessed::class => [
            SendPaymentNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
