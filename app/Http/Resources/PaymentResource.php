<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_number' => $this->payment_number,
            'amount' => number_format($this->amount, 2),
            'type' => $this->type,
            'type_label' => $this->payment_type_label,
            'status' => $this->status,
            'due_date' => $this->due_date,
            'paid_date' => $this->paid_date,
            'receipt_url' => $this->receipt_path ? asset('storage/' . $this->receipt_path) : null,
            'notes' => $this->notes,
            'admin_notes' => $this->admin_notes,
            'verified_at' => $this->verified_at,
            'room' => $this->when($this->room, function () {
                return new RoomResource($this->room);
            }),
            'user' => $this->when($this->user, function () {
                return new UserResource($this->user);
            }),
            'reservation' => $this->when($this->reservation, function () {
                return new ReservationResource($this->reservation);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
