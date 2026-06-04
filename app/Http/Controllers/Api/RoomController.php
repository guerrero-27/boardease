<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Room\StoreRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Http\Resources\RoomDetailResource;
use App\Models\Room;
use App\Models\RoomImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Room::with(['primaryImage', 'images']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        if ($request->has('capacity')) {
            $query->where('capacity', '>=', $request->capacity);
        }

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhere('room_number', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        $rooms = $query->orderBy('created_at', 'desc')->paginate(12);

        return response()->json([
            'success' => true,
            'data' => RoomResource::collection($rooms),
            'meta' => [
                'current_page' => $rooms->currentPage(),
                'last_page' => $rooms->lastPage(),
                'per_page' => $rooms->perPage(),
                'total' => $rooms->total(),
            ],
        ]);
    }

    public function show(Room $room): JsonResponse
    {
        $room->load(['images', 'primaryImage', 'user']);

        return response()->json([
            'success' => true,
            'data' => new RoomDetailResource($room),
        ]);
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = Room::create([
            'user_id' => $request->user()->id,
            'room_number' => $request->room_number,
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'capacity' => $request->capacity,
            'status' => $request->status ?? 'available',
            'amenities' => $request->amenities ?? [],
            'floor' => $request->floor,
            'room_size' => $request->room_size,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Room created successfully',
            'data' => new RoomDetailResource($room->load(['images', 'primaryImage'])),
        ], 201);
    }

    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        $room->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Room updated successfully',
            'data' => new RoomDetailResource($room->load(['images', 'primaryImage'])),
        ]);
    }

    public function destroy(Room $room): JsonResponse
    {
        foreach ($room->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }

        $room->delete();

        return response()->json([
            'success' => true,
            'message' => 'Room deleted successfully',
        ]);
    }

    public function uploadImages(Request $request, Room $room): JsonResponse
    {
        $request->validate([
            'images' => 'required|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $uploadedImages = [];

        foreach ($request->file('images') as $index => $image) {
            $path = $image->store('rooms', 'public');

            $roomImage = $room->images()->create([
                'image_path' => $path,
                'is_primary' => $index === 0 && !$room->images()->exists(),
                'sort_order' => $index,
            ]);

            $uploadedImages[] = $roomImage;
        }

        return response()->json([
            'success' => true,
            'message' => 'Images uploaded successfully',
            'data' => $uploadedImages,
        ]);
    }

    public function deleteImage(Room $room, RoomImage $image): JsonResponse
    {
        if ($image->room_id !== $room->id) {
            return response()->json([
                'success' => false,
                'message' => 'Image not found',
            ], 404);
        }

        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        if ($image->is_primary) {
            $newPrimary = $room->images()->first();
            if ($newPrimary) {
                $newPrimary->update(['is_primary' => true]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Image deleted successfully',
        ]);
    }

    public function setPrimaryImage(Room $room, RoomImage $image): JsonResponse
    {
        if ($image->room_id !== $room->id) {
            return response()->json([
                'success' => false,
                'message' => 'Image not found',
            ], 404);
        }

        $room->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Primary image updated successfully',
        ]);
    }

    public function available(Request $request): JsonResponse
    {
        $rooms = Room::with(['primaryImage', 'images'])
            ->available()
            ->with('amenities')
            ->orderBy('price', 'asc')
            ->paginate(12);

        return response()->json([
            'success' => true,
            'data' => RoomResource::collection($rooms),
            'meta' => [
                'current_page' => $rooms->currentPage(),
                'last_page' => $rooms->lastPage(),
                'per_page' => $rooms->perPage(),
                'total' => $rooms->total(),
            ],
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total' => Room::count(),
            'available' => Room::available()->count(),
            'occupied' => Room::occupied()->count(),
            'maintenance' => Room::where('status', 'maintenance')->count(),
            'reserved' => Room::where('status', 'reserved')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
