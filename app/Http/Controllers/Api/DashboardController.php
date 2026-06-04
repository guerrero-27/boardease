<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Reservation;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function tenant(Request $request): JsonResponse
    {
        $user = $request->user();

        $activeReservation = Reservation::with('room')
            ->where('user_id', $user->id)
            ->whereIn('status', ['approved', 'pending'])
            ->first();

        $currentBalance = Payment::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'rejected'])
            ->sum('amount');

        $recentAnnouncements = \App\Models\Announcement::active()
            ->published()
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();

        $availableRooms = Room::available()->count();

        $upcomingDuePayments = Payment::where('user_id', $user->id)
            ->pending()
            ->whereNotNull('due_date')
            ->where('due_date', '>=', now())
            ->where('due_date', '<=', now()->addDays(7))
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'welcome_message' => "Welcome back, {$user->name}!",
                'active_reservation' => $activeReservation,
                'current_balance' => $currentBalance,
                'available_rooms' => $availableRooms,
                'upcoming_due_payments' => $upcomingDuePayments,
                'recent_announcements' => $recentAnnouncements,
            ],
        ]);
    }

    public function admin(Request $request): JsonResponse
    {
        $totalTenants = User::where('role', 'tenant')->count();
        $availableRooms = Room::available()->count();
        $occupiedRooms = Room::occupied()->count();
        $pendingReservations = Reservation::pending()->count();

        $monthlyRevenue = Payment::verified()
            ->whereMonth('created_at', now()->month)
            ->sum('amount');

        $pendingPayments = Payment::pending()->count();

        $recentReservations = Reservation::with(['user', 'room'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentPayments = Payment::with(['user', 'room'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $roomStats = Room::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->status => $item->count]);

        return response()->json([
            'success' => true,
            'data' => [
                'total_tenants' => $totalTenants,
                'available_rooms' => $availableRooms,
                'occupied_rooms' => $occupiedRooms,
                'pending_reservations' => $pendingReservations,
                'pending_payments' => $pendingPayments,
                'monthly_revenue' => $monthlyRevenue,
                'recent_reservations' => $recentReservations,
                'recent_payments' => $recentPayments,
                'room_stats' => $roomStats,
            ],
        ]);
    }
}
