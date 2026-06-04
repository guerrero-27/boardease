<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::with(['room', 'user']);

        if ($request->user()->isAdmin()) {
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }
        } else {
            $query->where('user_id', $request->user()->id);
        }

        $reservations = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => ReservationResource::collection($reservations),
            'meta' => [
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
            ],
        ]);
    }

    public function myReservations(Request $request): JsonResponse
    {
        $reservations = Reservation::with(['room'])
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => ReservationResource::collection($reservations),
            'meta' => [
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
            ],
        ]);
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        $existingReservation = Reservation::where('user_id', $request->user()->id)
            ->whereIn('status', ['pending', 'approved'])
            ->first();

        if ($existingReservation) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active or pending reservation',
            ], 422);
        }

        $room = Room::find($request->room_id);

        if (!$room || !$room->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'This room is not available for reservation',
            ], 422);
        }

        $reservation = Reservation::create([
            'user_id' => $request->user()->id,
            'room_id' => $request->room_id,
            'reservation_code' => 'RES-' . strtoupper(Str::random(8)),
            'check_in_date' => $request->check_in_date,
            'check_out_date' => $request->check_out_date,
            'status' => 'pending',
            'notes' => $request->notes,
        ]);

        $room->update(['status' => 'reserved']);

        $admins = \App\Models\User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title' => 'New Reservation',
                'content' => "New reservation from {$request->user()->name} for Room {$room->room_number}",
                'type' => 'reservation',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reservation submitted successfully',
            'data' => new ReservationResource($reservation->load(['room', 'user'])),
        ], 201);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        $reservation->load(['room.images', 'user']);

        return response()->json([
            'success' => true,
            'data' => new ReservationResource($reservation),
        ]);
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation): JsonResponse
    {
        if (!$reservation->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending reservations can be updated',
            ], 422);
        }

        $reservation->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Reservation updated successfully',
            'data' => new ReservationResource($reservation->load(['room', 'user'])),
        ]);
    }

    public function approve(Request $request, Reservation $reservation): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!$reservation->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending reservations can be approved',
            ], 422);
        }

        $room = $reservation->room;

        if ($room->current_occupancy >= $room->capacity) {
            return response()->json([
                'success' => false,
                'message' => 'Room has reached maximum capacity',
            ], 422);
        }

        $reservation->update([
            'status' => 'approved',
            'admin_response' => $request->admin_response,
            'responded_at' => now(),
        ]);

        $room->update([
            'status' => 'occupied',
            'current_occupancy' => $room->current_occupancy + 1,
        ]);

        Notification::create([
            'user_id' => $reservation->user_id,
            'title' => 'Reservation Approved',
            'content' => "Your reservation for Room {$room->room_number} has been approved!",
            'type' => 'reservation',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reservation approved successfully',
            'data' => new ReservationResource($reservation->load(['room', 'user'])),
        ]);
    }

    public function reject(Request $request, Reservation $reservation): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!$reservation->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending reservations can be rejected',
            ], 422);
        }

        $room = $reservation->room;

        $reservation->update([
            'status' => 'rejected',
            'admin_response' => $request->admin_response ?? 'Reservation was rejected.',
            'responded_at' => now(),
        ]);

        $room->update(['status' => 'available']);

        Notification::create([
            'user_id' => $reservation->user_id,
            'title' => 'Reservation Rejected',
            'content' => "Your reservation for Room {$room->room_number} has been rejected. Reason: {$reservation->admin_response}",
            'type' => 'reservation',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reservation rejected successfully',
            'data' => new ReservationResource($reservation->load(['room', 'user'])),
        ]);
    }

    public function cancel(Request $request, Reservation $reservation): JsonResponse
    {
        if ($reservation->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!$reservation->isPending() && !$reservation->isApproved()) {
            return response()->json([
                'success' => false,
                'message' => 'This reservation cannot be cancelled',
            ], 422);
        }

        $room = $reservation->room;

        $reservation->update(['status' => 'cancelled']);

        if ($reservation->isApproved()) {
            $room->update([
                'current_occupancy' => max(0, $room->current_occupancy - 1),
            ]);

            if ($room->current_occupancy < $room->capacity) {
                $room->update(['status' => 'available']);
            }
        } else {
            $room->update(['status' => 'available']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reservation cancelled successfully',
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total' => Reservation::count(),
            'pending' => Reservation::pending()->count(),
            'approved' => Reservation::approved()->count(),
            'rejected' => Reservation::where('status', 'rejected')->count(),
            'cancelled' => Reservation::where('status', 'cancelled')->count(),
            'completed' => Reservation::where('status', 'completed')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
