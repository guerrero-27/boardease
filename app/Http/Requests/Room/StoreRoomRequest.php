<?php

namespace App\Http\Requests\Room;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'room_number' => 'required|string|max:10|unique:rooms,room_number',
            'title' => 'required|string|max:100',
            'description' => 'sometimes|string',
            'price' => 'required|numeric|min:0',
            'capacity' => 'required|integer|min:1',
            'status' => 'sometimes|in:available,occupied,maintenance,reserved',
            'amenities' => 'sometimes|array',
            'amenities.*' => 'string',
            'floor' => 'sometimes|string|max:10',
            'room_size' => 'sometimes|integer|min:1',
        ];
    }
}
