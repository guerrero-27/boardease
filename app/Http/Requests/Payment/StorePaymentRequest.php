<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_id' => 'required|exists:rooms,id',
            'reservation_id' => 'sometimes|exists:reservations,id',
            'amount' => 'required|numeric|min:0',
            'type' => 'required|in:rent,water,electricity,deposit,penalty,other',
            'due_date' => 'sometimes|date',
            'notes' => 'sometimes|string|max:1000',
            'receipt' => 'sometimes|file|mimes:jpeg,png,jpg,gif,pdf|max:5120',
        ];
    }
}
