<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TenantController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'tenant');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $tenants = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($tenants),
            'meta' => [
                'current_page' => $tenants->currentPage(),
                'last_page' => $tenants->lastPage(),
                'per_page' => $tenants->perPage(),
                'total' => $tenants->total(),
            ],
        ]);
    }

    public function show(User $tenant): JsonResponse
    {
        if (!$tenant->isTenant()) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $tenant->load(['reservations.room', 'payments.room']);

        return response()->json([
            'success' => true,
            'data' => new UserResource($tenant),
        ]);
    }

    public function update(Request $request, User $tenant): JsonResponse
    {
        if (!$tenant->isTenant()) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
            'address' => 'sometimes|string|max:500',
            'status' => 'sometimes|in:active,inactive,pending',
        ]);

        $tenant->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Tenant updated successfully',
            'data' => new UserResource($tenant),
        ]);
    }

    public function destroy(User $tenant): JsonResponse
    {
        if (!$tenant->isTenant()) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $tenant->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenant removed successfully',
        ]);
    }

    public function toggleStatus(User $tenant): JsonResponse
    {
        if (!$tenant->isTenant()) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $newStatus = $tenant->status === 'active' ? 'inactive' : 'active';
        $tenant->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'message' => 'Tenant status updated',
            'data' => new UserResource($tenant),
        ]);
    }
}
