<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'amount' => 'sometimes|numeric|min:0',
            'type' => 'sometimes|in:rent,water,electricity,deposit,penalty,other',
            'status' => 'sometimes|in:pending,verified,rejected,cancelled',
            'due_date' => 'sometimes|date',
            'paid_date' => 'sometimes|date',
            'notes' => 'sometimes|string|max:1000',
            'admin_notes' => 'sometimes|string|max:1000',
        ];
    }
}
