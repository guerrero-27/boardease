<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Reservation;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function revenue(Request $request): JsonResponse
    {
        $startDate = $request->start_date ?? Carbon::now()->startOfMonth();
        $endDate = $request->end_date ?? Carbon::now()->endOfMonth();

        $payments = Payment::verified()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['user', 'room'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalRevenue = $payments->sum('amount');

        $byType = Payment::verified()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->type => $item->total]);

        $dailyRevenue = Payment::verified()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'start' => $startDate,
                    'end' => $endDate,
                ],
                'total_revenue' => $totalRevenue,
                'by_type' => $byType,
                'daily_revenue' => $dailyRevenue,
                'payments' => $payments,
            ],
        ]);
    }

    public function occupancy(Request $request): JsonResponse
    {
        $rooms = Room::withCount('reservations')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalRooms = $rooms->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $availableRooms = $rooms->where('status', 'available')->count();
        $maintenanceRooms = $rooms->where('status', 'maintenance')->count();

        $occupancyRate = $totalRooms > 0 ? ($occupiedRooms / $totalRooms) * 100 : 0;

        $totalCapacity = $rooms->sum('capacity');
        $totalOccupancy = $rooms->sum('current_occupancy');
        $utilizationRate = $totalCapacity > 0 ? ($totalOccupancy / $totalCapacity) * 100 : 0;

        $roomsByStatus = Room::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->status => $item->count]);

        return response()->json([
            'success' => true,
            'data' => [
                'total_rooms' => $totalRooms,
                'occupied_rooms' => $occupiedRooms,
                'available_rooms' => $availableRooms,
                'maintenance_rooms' => $maintenanceRooms,
                'occupancy_rate' => round($occupancyRate, 2),
                'utilization_rate' => round($utilizationRate, 2),
                'total_capacity' => $totalCapacity,
                'total_occupancy' => $totalOccupancy,
                'rooms_by_status' => $roomsByStatus,
                'rooms' => $rooms,
            ],
        ]);
    }

    public function payment(Request $request): JsonResponse
    {
        $startDate = $request->start_date ?? Carbon::now()->startOfMonth();
        $endDate = $request->end_date ?? Carbon::now()->endOfMonth();

        $payments = Payment::with(['user', 'room'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();

        $byStatus = Payment::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->status => $item->count]);

        $byType = Payment::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->type => $item->count]);

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'start' => $startDate,
                    'end' => $endDate,
                ],
                'payments' => $payments,
                'by_status' => $byStatus,
                'by_type' => $byType,
            ],
        ]);
    }

    public function summary(): JsonResponse
    {
        $summary = [
            'total_tenants' => User::where('role', 'tenant')->count(),
            'total_rooms' => Room::count(),
            'total_reservations' => Reservation::count(),
            'total_revenue' => Payment::verified()->sum('amount'),
            'monthly_revenue' => Payment::verified()
                ->whereMonth('created_at', now()->month)
                ->sum('amount'),
            'pending_reservations' => Reservation::pending()->count(),
            'pending_payments' => Payment::pending()->count(),
            'occupancy_rate' => Room::count() > 0
                ? round((Room::occupied()->count() / Room::count()) * 100, 2)
                : 0,
        ];

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
