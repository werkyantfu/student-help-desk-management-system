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
use App\Http\Controllers\Api\Tickets\AssignmentController;
use App\Http\Controllers\Api\Tickets\AttachmentController;
use App\Http\Controllers\Api\Tickets\CommentController;
use App\Http\Controllers\Api\Tickets\FeedbackController;
use App\Http\Controllers\Api\Tickets\ReopenController;
use App\Http\Controllers\Api\Tickets\StatusController;
use App\Http\Controllers\Api\Tickets\TicketController;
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
        Route::patch('/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead']);
    });

    // Catalog (read-only reference data for forms)
    Route::prefix('catalog')->group(function (): void {
        Route::get('/departments', [CatalogController::class, 'departments']);
        Route::get('/categories', [CatalogController::class, 'categories']);
        Route::get('/technicians', [CatalogController::class, 'technicians'])
            ->middleware('role:supervisor,admin');
    });

    // Knowledge Base (read: all authenticated; write: staff)
    Route::prefix('kb')->group(function (): void {
        Route::get('/', [ArticleController::class, 'index']);
        Route::get('/{article}', [ArticleController::class, 'show']);
        Route::middleware('role:technician,supervisor,admin')->group(function (): void {
            Route::post('/', [ArticleController::class, 'store']);
            Route::patch('/{article}', [ArticleController::class, 'update']);
            Route::delete('/{article}', [ArticleController::class, 'destroy']);
        });
    });

    // Tickets
    Route::prefix('tickets')->group(function (): void {
        Route::get('/', [TicketController::class, 'index']);
        Route::post('/', [TicketController::class, 'store']);
        Route::get('/{ticket}', [TicketController::class, 'show']);
        Route::delete('/{ticket}', [TicketController::class, 'destroy'])
            ->middleware('role:admin');

        // Status transition
        Route::patch('/{ticket}/status', StatusController::class);

        // Assignment (supervisor + admin)
        Route::post('/{ticket}/assign', AssignmentController::class)
            ->middleware('role:supervisor,admin');

        // Reopen (student)
        Route::post('/{ticket}/reopen', ReopenController::class)
            ->middleware('role:student');

        // Comments
        Route::get('/{ticket}/comments', [CommentController::class, 'index']);
        Route::post('/{ticket}/comments', [CommentController::class, 'store']);

        // Attachments
        Route::post('/{ticket}/attachments', [AttachmentController::class, 'store']);
        Route::delete('/{ticket}/attachments/{attachment}', [AttachmentController::class, 'destroy']);

        // Feedback (student, resolved/closed only)
        Route::post('/{ticket}/feedback', [FeedbackController::class, 'store'])
            ->middleware('role:student');
    });

    // Reports (supervisor + admin)
    Route::prefix('reports')->middleware('role:supervisor,admin')->group(function (): void {
        Route::get('/summary', [ReportController::class, 'summary']);
        Route::get('/overdue', [ReportController::class, 'overdue']);
    });

    // Admin
    Route::prefix('admin')->middleware('role:admin')->group(function (): void {
        Route::apiResource('users', UserController::class);
        Route::apiResource('departments', DepartmentController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/audit-logs/ticket/{ticketId}', [AuditLogController::class, 'forTicket']);
    });
});
