<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingInitiateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_id' => 'required|integer|exists:rooms,id',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'number_of_guests' => 'required|integer|min:1|max:10',
            'special_requests' => 'nullable|string|max:1000',
            'services' => 'nullable|array',
            'services.*.id' => 'integer|exists:services,id',
            'services.*.quantity' => 'integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'room_id.required' => 'Room is required',
            'room_id.exists' => 'Invalid room selected',
            'check_in_date.required' => 'Check-in date is required',
            'check_in_date.after_or_equal' => 'Check-in date must be today or later',
            'check_out_date.required' => 'Check-out date is required',
            'check_out_date.after' => 'Check-out date must be after check-in date',
            'number_of_guests.required' => 'Number of guests is required',
            'number_of_guests.min' => 'At least 1 guest is required',
        ];
    }
}
