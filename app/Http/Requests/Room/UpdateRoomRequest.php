<?php

namespace App\Http\Requests\Room;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'room_number' => 'sometimes|string|max:10|unique:rooms,room_number,' . $this->route('room'),
            'title' => 'sometimes|string|max:100',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'capacity' => 'sometimes|integer|min:1',
            'current_occupancy' => 'sometimes|integer|min:0',
            'status' => 'sometimes|in:available,occupied,maintenance,reserved',
            'amenities' => 'sometimes|array',
            'amenities.*' => 'string',
            'floor' => 'sometimes|string|max:10',
            'room_size' => 'sometimes|integer|min:1',
        ];
    }
}
