<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingInitiateRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Service;
use App\Events\BookingCreated;
use App\Events\BookingConfirmed;
use App\Events\BookingCancelled;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Display a listing of bookings
     */
    public function index()
    {
        $user = auth()->user();
        $query = $user->isAdmin() ? Booking::query() : $user->bookings();
        
        $bookings = $query->with(['room', 'user'])->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $bookings,
        ]);
    }

    /**
     * Display the specified booking
     */
    public function show(Booking $booking)
    {
        $this->authorize('view', $booking);

        return response()->json([
            'success' => true,
            'data' => $booking->load(['room', 'user', 'services']),
        ]);
    }

    /**
     * Step 1: Initiate booking (create reservation)
     */
    public function initiate(BookingInitiateRequest $request)
    {
        $user = auth()->user();
        $room = Room::findOrFail($request->room_id);

        if (!$room->isAvailable($request->check_in_date, $request->check_out_date)) {
            return response()->json([
                'success' => false,
                'message' => 'Room is not available for the selected dates',
            ], 422);
        }

        return DB::transaction(function () use ($request, $user, $room) {
            $numberOfNights = \Carbon\Carbon::parse($request->check_out_date)
                ->diffInDays(\Carbon\Carbon::parse($request->check_in_date));
            
            $totalPrice = $room->price_per_night * $numberOfNights;

            $booking = Booking::create([
                'user_id' => $user->id,
                'room_id' => $room->id,
                'check_in_date' => $request->check_in_date,
                'check_out_date' => $request->check_out_date,
                'number_of_guests' => $request->number_of_guests,
                'total_price' => $totalPrice,
                'status' => 'initiated',
                'reservation_code' => 'RES-' . strtoupper(Str::random(10)),
                'special_requests' => $request->special_requests,
            ]);

            if ($request->has('services') && is_array($request->services)) {
                $serviceIds = collect($request->services)
                    ->map(function ($service) use ($room) {
                        $serviceModel = Service::findOrFail($service['id']);
                        return [
                            'id' => $service['id'],
                            'quantity' => $service['quantity'] ?? 1,
                            'price' => $serviceModel->price,
                        ];
                    })
                    ->keyBy('id')
                    ->toArray();

                foreach ($serviceIds as $serviceId => $serviceData) {
                    $booking->services()->attach($serviceId, [
                        'quantity' => $serviceData['quantity'],
                        'price' => $serviceData['price'],
                    ]);

                    $totalPrice += $serviceData['price'] * $serviceData['quantity'];
                }

                $booking->update(['total_price' => $totalPrice]);
            }

            BookingCreated::dispatch($booking);

            return response()->json([
                'success' => true,
                'message' => 'Booking initiated successfully',
                'data' => [
                    'booking' => $booking->load('services'),
                    'next_step' => 'confirm',
                ],
            ], 201);
        });
    }

    /**
     * Step 2: Confirm booking
     */
    public function confirm(Booking $booking)
    {
        $this->authorize('update', $booking);

        if ($booking->status !== 'initiated') {
            return response()->json([
                'success' => false,
                'message' => 'Only initiated bookings can be confirmed',
            ], 422);
        }

        $booking->update(['status' => 'confirmed']);
        BookingConfirmed::dispatch($booking);

        return response()->json([
            'success' => true,
            'message' => 'Booking confirmed successfully',
            'data' => [
                'booking' => $booking,
                'next_step' => 'complete',
            ],
        ]);
    }

    /**
     * Step 3: Complete booking (after payment)
     */
    public function complete(Booking $booking)
    {
        $this->authorize('update', $booking);

        if ($booking->status !== 'confirmed') {
            return response()->json([
                'success' => false,
                'message' => 'Only confirmed bookings can be completed',
            ], 422);
        }

        $hasCompletedPayment = $booking->payments()
            ->where('status', 'completed')
            ->exists();

        if (!$hasCompletedPayment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment must be completed before finishing booking',
            ], 422);
        }

        $booking->update(['status' => 'completed']);

        return response()->json([
            'success' => true,
            'message' => 'Booking completed successfully',
            'data' => $booking,
        ]);
    }

    /**
     * Cancel booking
     */
    public function cancel(Booking $booking)
    {
        $this->authorize('update', $booking);

        if (in_array($booking->status, ['completed', 'cancelled'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel ' . $booking->status . ' bookings',
            ], 422);
        }

        $booking->update(['status' => 'cancelled']);
        BookingCancelled::dispatch($booking);

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully',
            'data' => $booking,
        ]);
    }
}
