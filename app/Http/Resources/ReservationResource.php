<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reservation_code' => $this->reservation_code,
            'check_in_date' => $this->check_in_date,
            'check_out_date' => $this->check_out_date,
            'status' => $this->status,
            'notes' => $this->notes,
            'admin_response' => $this->admin_response,
            'responded_at' => $this->responded_at,
            'duration' => $this->duration,
            'room' => $this->when($this->room, function () {
                return new RoomResource($this->room);
            }),
            'user' => $this->when($this->user, function () {
                return new UserResource($this->user);
            }),
            'payments' => $this->when($this->payments, function () {
                return PaymentResource::collection($this->payments);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
