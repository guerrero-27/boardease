<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\TenantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| BoardEase API Routes for Mobile Application
|
*/

// Public Routes
Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'Welcome to BoardEase API',
        'version' => '1.0.0',
    ]);
});

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'status' => 'healthy',
        'timestamp' => now(),
    ]);
});

// Authentication Routes (Public)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Public Room browsing
Route::get('/rooms', [RoomController::class, 'index']);
Route::get('/rooms/available', [RoomController::class, 'available']);
Route::get('/rooms/{room}', [RoomController::class, 'show']);

// Public Announcements
Route::get('/announcements', [AnnouncementController::class, 'index']);
Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show']);

// Protected Routes (Requires Authentication)
Route::middleware('auth:sanctum')->group(function () {

    // Auth Routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/change-password', [AuthController::class, 'changePassword']);
    });

    // Dashboard Routes
    Route::get('/dashboard', [DashboardController::class, 'tenant']);
    Route::get('/dashboard/admin', [DashboardController::class, 'admin']);

    // Room Routes
    Route::prefix('rooms')->group(function () {
        Route::post('/', [RoomController::class, 'store']);
        Route::put('/{room}', [RoomController::class, 'update']);
        Route::delete('/{room}', [RoomController::class, 'destroy']);
        Route::post('/{room}/images', [RoomController::class, 'uploadImages']);
        Route::delete('/{room}/images/{image}', [RoomController::class, 'deleteImage']);
        Route::put('/{room}/images/{image}/primary', [RoomController::class, 'setPrimaryImage']);
        Route::get('/stats', [RoomController::class, 'stats']);
    });

    // Reservation Routes
    Route::prefix('reservations')->group(function () {
        Route::get('/', [ReservationController::class, 'index']);
        Route::get('/my', [ReservationController::class, 'myReservations']);
        Route::post('/', [ReservationController::class, 'store']);
        Route::get('/{reservation}', [ReservationController::class, 'show']);
        Route::put('/{reservation}', [ReservationController::class, 'update']);
        Route::post('/{reservation}/approve', [ReservationController::class, 'approve']);
        Route::post('/{reservation}/reject', [ReservationController::class, 'reject']);
        Route::post('/{reservation}/cancel', [ReservationController::class, 'cancel']);
        Route::get('/stats', [ReservationController::class, 'stats']);
    });

    // Payment Routes
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::get('/my', [PaymentController::class, 'myPayments']);
        Route::post('/', [PaymentController::class, 'store']);
        Route::get('/{payment}', [PaymentController::class, 'show']);
        Route::post('/{payment}/verify', [PaymentController::class, 'verify']);
        Route::post('/{payment}/reject', [PaymentController::class, 'reject']);
        Route::get('/dashboard', [PaymentController::class, 'dashboard']);
        Route::get('/stats', [PaymentController::class, 'stats']);
        Route::post('/generate-bill', [PaymentController::class, 'generateBill']);
    });

    // Announcement Routes
    Route::prefix('announcements')->group(function () {
        Route::post('/', [AnnouncementController::class, 'store']);
        Route::put('/{announcement}', [AnnouncementController::class, 'update']);
        Route::delete('/{announcement}', [AnnouncementController::class, 'destroy']);
        Route::post('/{announcement}/toggle-status', [AnnouncementController::class, 'toggleStatus']);
    });

    // Notification Routes
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::put('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::put('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/{notification}', [NotificationController::class, 'destroy']);
    });

    // Chatbot Routes
    Route::prefix('chatbot')->group(function () {
        Route::post('/send', [ChatbotController::class, 'sendMessage']);
        Route::get('/history', [ChatbotController::class, 'chatHistory']);
        Route::delete('/clear', [ChatbotController::class, 'clearHistory']);
        Route::get('/quick-replies', [ChatbotController::class, 'quickReplies']);
    });

    // Admin Only Routes
    Route::middleware('role:admin')->group(function () {

        // Tenant Management
        Route::prefix('tenants')->group(function () {
            Route::get('/', [TenantController::class, 'index']);
            Route::get('/{tenant}', [TenantController::class, 'show']);
            Route::put('/{tenant}', [TenantController::class, 'update']);
            Route::delete('/{tenant}', [TenantController::class, 'destroy']);
            Route::post('/{tenant}/toggle-status', [TenantController::class, 'toggleStatus']);
        });

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/revenue', [ReportController::class, 'revenue']);
            Route::get('/occupancy', [ReportController::class, 'occupancy']);
            Route::get('/payment', [ReportController::class, 'payment']);
            Route::get('/summary', [ReportController::class, 'summary']);
        });
    });
});
