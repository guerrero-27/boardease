<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'room_number' => $this->room_number,
            'title' => $this->title,
            'description' => $this->description,
            'price' => number_format($this->price, 2),
            'capacity' => $this->capacity,
            'current_occupancy' => $this->current_occupancy,
            'status' => $this->status,
            'amenities' => $this->amenities ?? [],
            'floor' => $this->floor,
            'room_size' => $this->room_size,
            'availability' => $this->availability,
            'primary_image' => $this->when($this->primaryImage, function () {
                return new RoomImageResource($this->primaryImage);
            }),
            'images' => $this->when($this->images, function () {
                return RoomImageResource::collection($this->images);
            }),
            'owner' => $this->when($this->user, function () {
                return new UserResource($this->user);
            }),
            'reservations' => $this->when($this->reservations, function () {
                return ReservationResource::collection($this->reservations);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
