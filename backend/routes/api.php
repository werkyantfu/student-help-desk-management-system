<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DepartmentController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\MeController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Auth\ResetPasswordController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\KnowledgeBase\ArticleController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SupportRequests\AssignmentController;
use App\Http\Controllers\Api\SupportRequests\AttachmentController;
use App\Http\Controllers\Api\SupportRequests\CommentController;
use App\Http\Controllers\Api\SupportRequests\FeedbackController;
use App\Http\Controllers\Api\SupportRequests\ReopenController;
use App\Http\Controllers\Api\SupportRequests\StatusController;
use App\Http\Controllers\Api\SupportRequests\SupportRequestController;
use Illuminate\Support\Facades\Route;

// ─── Health ──────────────────────────────────────────────────────────────────
Route::get('/health', fn () => response()->json(['status' => 'ok']));

// ─── Public Auth ─────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function (): void {
    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class);
    Route::post('/forgot-password', ForgotPasswordController::class);
    Route::post('/reset-password', ResetPasswordController::class);
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->name('verification.verify');
});

// ─── Authenticated routes ─────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'active.user'])->group(function (): void {

    // Auth
    Route::prefix('auth')->group(function (): void {
        Route::get('/me', MeController::class);
        Route::post('/logout', LogoutController::class);
        Route::post('/email/verification-notification', [EmailVerificationController::class, 'send']);
    });

    // Notifications
    Route::prefix('notifications')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread', [NotificationController::class, 'unread']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead']);
    });

    // Catalog (read-only reference data for forms)
    Route::prefix('catalog')->group(function (): void {
        Route::get('/departments', [CatalogController::class, 'departments']);
        Route::get('/categories', [CatalogController::class, 'categories']);
        Route::get('/technicians', [CatalogController::class, 'technicians'])
            ->middleware('role:facility_service_manager,admin');
    });

    // Knowledge Base (read: all authenticated; write: staff)
    Route::prefix('kb')->group(function (): void {
        Route::get('/', [ArticleController::class, 'index']);
        Route::get('/{article}', [ArticleController::class, 'show']);
        Route::middleware('role:technician,facility_service_manager,admin')->group(function (): void {
            Route::post('/', [ArticleController::class, 'store']);
            Route::patch('/{article}', [ArticleController::class, 'update']);
            Route::delete('/{article}', [ArticleController::class, 'destroy']);
        });
    });

    // Support Requests (canonical path) + legacy /tickets alias
    $registerSupportRequestRoutes = static function (): void {
        Route::get('/', [SupportRequestController::class, 'index']);
        Route::get('/stats', [SupportRequestController::class, 'stats']);
        Route::post('/', [SupportRequestController::class, 'store']);
        Route::get('/{ticket}', [SupportRequestController::class, 'show']);
        Route::delete('/{ticket}', [SupportRequestController::class, 'destroy'])
            ->middleware('role:admin');

        // Status transition
        Route::patch('/{ticket}/status', StatusController::class);

        // Assignment (facility service manager + admin)
        Route::post('/{ticket}/assign', AssignmentController::class)
            ->middleware('role:facility_service_manager,admin');

        // Reopen (student)
        Route::post('/{ticket}/reopen', ReopenController::class)
            ->middleware('role:student');

        // Comments
        Route::get('/{ticket}/comments', [CommentController::class, 'index']);
        Route::post('/{ticket}/comments', [CommentController::class, 'store']);

        // Attachments
        Route::post('/{ticket}/attachments', [AttachmentController::class, 'store']);
        Route::get('/{ticket}/attachments/{attachment}', [AttachmentController::class, 'download']);
        Route::delete('/{ticket}/attachments/{attachment}', [AttachmentController::class, 'destroy']);

        // Feedback (student, resolved/closed only)
        Route::post('/{ticket}/feedback', [FeedbackController::class, 'store'])
            ->middleware('role:student');
    };

    Route::prefix('support-requests')->group($registerSupportRequestRoutes);
    Route::prefix('tickets')->group($registerSupportRequestRoutes);

    // Reports (facility service manager + admin)
    Route::prefix('reports')->middleware('role:facility_service_manager,admin')->group(function (): void {
        Route::get('/summary', [ReportController::class, 'summary']);
        Route::get('/overdue', [ReportController::class, 'overdue']);
    });

    // Admin
    Route::prefix('admin')->middleware('role:admin')->group(function (): void {
        Route::apiResource('users', UserController::class);
        Route::apiResource('departments', DepartmentController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/audit-logs/support-request/{ticketId}', [AuditLogController::class, 'forTicket']);
        Route::get('/audit-logs/ticket/{ticketId}', [AuditLogController::class, 'forTicket']);
    });
});
