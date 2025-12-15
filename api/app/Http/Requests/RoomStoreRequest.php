<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoomStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|min:3|max:255',
            'description' => 'nullable|string|max:1000',
            'capacity' => 'required|integer|min:1|max:100',
            'price_per_night' => 'required|numeric|min:0.01',
            'status' => 'nullable|in:available,unavailable,maintenance',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Room name is required',
            'capacity.required' => 'Capacity is required',
            'price_per_night.required' => 'Price per night is required',
            'price_per_night.numeric' => 'Price must be a number',
        ];
    }
}
