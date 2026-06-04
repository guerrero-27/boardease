<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\Notification;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['room', 'user', 'reservation']);

        if ($request->user()->isAdmin()) {
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }
        } else {
            $query->where('user_id', $request->user()->id);
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function myPayments(Request $request): JsonResponse
    {
        $payments = Payment::with(['room', 'reservation'])
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $paymentNumber = 'PAY-' . strtoupper(Str::random(10));

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'room_id' => $request->room_id,
            'reservation_id' => $request->reservation_id,
            'payment_number' => $paymentNumber,
            'amount' => $request->amount,
            'type' => $request->type ?? 'rent',
            'status' => 'pending',
            'due_date' => $request->due_date,
            'paid_date' => now(),
            'notes' => $request->notes,
        ]);

        if ($request->hasFile('receipt')) {
            $path = $request->file('receipt')->store('receipts', 'public');
            $payment->update(['receipt_path' => $path]);
        }

        $admins = \App\Models\User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title' => 'New Payment Submitted',
                'content' => "Payment of ₱{$request->amount} from {$request->user()->name}",
                'type' => 'payment',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment submitted successfully',
            'data' => new PaymentResource($payment->load(['room', 'user'])),
        ], 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->load(['room.images', 'user', 'reservation']);

        return response()->json([
            'success' => true,
            'data' => new PaymentResource($payment),
        ]);
    }

    public function verify(Request $request, Payment $payment): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!$payment->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payments can be verified',
            ], 422);
        }

        $payment->update([
            'status' => 'verified',
            'admin_notes' => $request->admin_notes,
            'verified_at' => now(),
        ]);

        Notification::create([
            'user_id' => $payment->user_id,
            'title' => 'Payment Verified',
            'content' => "Your payment of ₱{$payment->amount} has been verified!",
            'type' => 'payment',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment verified successfully',
            'data' => new PaymentResource($payment->load(['room', 'user'])),
        ]);
    }

    public function reject(Request $request, Payment $payment): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!$payment->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payments can be rejected',
            ], 422);
        }

        $payment->update([
            'status' => 'rejected',
            'admin_notes' => $request->admin_notes ?? 'Payment was rejected.',
        ]);

        Notification::create([
            'user_id' => $payment->user_id,
            'title' => 'Payment Rejected',
            'content' => "Your payment of ₱{$payment->amount} has been rejected. Reason: {$payment->admin_notes}",
            'type' => 'payment',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment rejected successfully',
            'data' => new PaymentResource($payment->load(['room', 'user'])),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $currentBalance = Payment::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'rejected'])
            ->sum('amount');

        $monthlyRent = Room::whereHas('payments', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->where('type', 'rent')
                ->whereMonth('created_at', now()->month);
        })->value('price') ?? 0;

        $pendingPayments = Payment::where('user_id', $user->id)
            ->pending()
            ->count();

        $overduePayments = Payment::where('user_id', $user->id)
            ->overdue()
            ->count();

        $recentPayments = Payment::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'current_balance' => $currentBalance,
                'monthly_rent' => $monthlyRent,
                'pending_payments' => $pendingPayments,
                'overdue_payments' => $overduePayments,
                'recent_payments' => PaymentResource::collection($recentPayments),
            ],
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total' => Payment::count(),
            'pending' => Payment::pending()->count(),
            'verified' => Payment::verified()->count(),
            'rejected' => Payment::where('status', 'rejected')->count(),
            'total_revenue' => Payment::verified()->sum('amount'),
            'monthly_revenue' => Payment::verified()
                ->whereMonth('created_at', now()->month)
                ->sum('amount'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    public function generateBill(Request $request): JsonResponse
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'type' => 'required|in:rent,water,electricity',
            'amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
        ]);

        $room = Room::find($request->room_id);

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'room_id' => $request->room_id,
            'payment_number' => 'PAY-' . strtoupper(Str::random(10)),
            'amount' => $request->amount,
            'type' => $request->type,
            'status' => 'pending',
            'due_date' => $request->due_date,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bill generated successfully',
            'data' => new PaymentResource($payment->load(['room', 'user'])),
        ], 201);
    }
}
