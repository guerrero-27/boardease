<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use App\Http\Requests\Announcement\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Announcement::with('user');

        if ($request->user()->isAdmin()) {
            if ($request->has('status')) {
                if ($request->status === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->status === 'inactive') {
                    $query->where('is_active', false);
                }
            }
        } else {
            $query->where('is_active', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now());
        }

        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        $announcements = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => AnnouncementResource::collection($announcements),
            'meta' => [
                'current_page' => $announcements->currentPage(),
                'last_page' => $announcements->lastPage(),
                'per_page' => $announcements->perPage(),
                'total' => $announcements->total(),
            ],
        ]);
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $announcement = Announcement::create([
            'user_id' => $request->user()->id,
            'title' => $request->title,
            'content' => $request->content,
            'priority' => $request->priority ?? 'normal',
            'is_active' => $request->is_active ?? true,
            'published_at' => $request->published_at ?? now(),
        ]);

        if ($request->send_notification) {
            $tenants = User::where('role', 'tenant')->get();
            foreach ($tenants as $tenant) {
                Notification::create([
                    'user_id' => $tenant->id,
                    'title' => 'New Announcement',
                    'content' => $request->title,
                    'type' => 'announcement',
                    'data' => ['announcement_id' => $announcement->id],
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Announcement created successfully',
            'data' => new AnnouncementResource($announcement->load('user')),
        ], 201);
    }

    public function show(Announcement $announcement): JsonResponse
    {
        $announcement->load('user');

        return response()->json([
            'success' => true,
            'data' => new AnnouncementResource($announcement),
        ]);
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $announcement->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Announcement updated successfully',
            'data' => new AnnouncementResource($announcement->load('user')),
        ]);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $announcement->delete();

        return response()->json([
            'success' => true,
            'message' => 'Announcement deleted successfully',
        ]);
    }

    public function toggleStatus(Announcement $announcement): JsonResponse
    {
        $announcement->update(['is_active' => !$announcement->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Announcement status updated',
            'data' => new AnnouncementResource($announcement->load('user')),
        ]);
    }
}
