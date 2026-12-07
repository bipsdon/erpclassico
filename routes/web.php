<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BillingDashboardController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientPaymentController;
use App\Http\Controllers\CustomBillController;
use App\Http\Controllers\BulkOrderController;
use App\Http\Controllers\OrderImportController;
use App\Http\Controllers\Schedule\GanttController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CapacityController;
use App\Http\Controllers\ColorCodeController;
use App\Http\Controllers\Dashboard\DeliveryInchargeController;
use App\Http\Controllers\Dashboard\DesignerController;
use App\Http\Controllers\Dashboard\HistoryController;
use App\Http\Controllers\Dashboard\PipelineManagerController;
use App\Http\Controllers\Dashboard\PrintingManagerController;
use App\Http\Controllers\Dashboard\SewingManagerController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\RefreshmentController;
use App\Http\Controllers\Reports\StaffPerformanceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ─── Public ──────────────────────────────────────────────────
Route::get('/', fn () => redirect()->route('login'));

// ─── Auth ────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',  [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // Password reset (no email — token shown to admin, relayed manually)
    Route::get('/forgot-password',  [PasswordResetController::class, 'showForgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetToken'])->name('password.send-token');
    Route::get('/reset-password',   [PasswordResetController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password',  [PasswordResetController::class, 'resetPassword'])->name('password.reset');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ─── Authenticated ───────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Smart redirect to role-specific dashboard
    Route::get('/dashboard', function () {
        $role = auth()->user()->role;

        return match ($role) {
            'pipeline_manager' => redirect()->route('dashboard.pipeline'),
            'designer'         => redirect()->route('dashboard.designer'),
            'printing_manager' => redirect()->route('dashboard.printing'),
            'sewing_manager'   => redirect()->route('dashboard.sewing'),
            'delivery_incharge'=> redirect()->route('dashboard.delivery'),
            default            => abort(403, 'Role not configured.'),
        };
    })->name('dashboard');

    // Delivery Incharge
    Route::get('/dashboard/delivery',
        [DeliveryInchargeController::class, 'index'])
        ->middleware('role:pipeline_manager,delivery_incharge')
        ->name('dashboard.delivery');

    // Pipeline Manager — full visibility
    Route::get('/dashboard/pipeline',
        [PipelineManagerController::class, 'index'])
        ->middleware('role:pipeline_manager')
        ->name('dashboard.pipeline');

    // Designer
    Route::get('/dashboard/designer',
        [DesignerController::class, 'index'])
        ->middleware('role:pipeline_manager,designer')
        ->name('dashboard.designer');

    Route::get('/dashboard/designer/performance',
        [DesignerController::class, 'performance'])
        ->middleware('role:pipeline_manager,designer')
        ->name('dashboard.designer.performance');

    // Printing Manager
    Route::get('/dashboard/printing',
        [PrintingManagerController::class, 'index'])
        ->middleware('role:pipeline_manager,printing_manager')
        ->name('dashboard.printing');

    Route::get('/dashboard/printing/performance',
        [PrintingManagerController::class, 'performance'])
        ->middleware('role:pipeline_manager,printing_manager')
        ->name('dashboard.printing.performance');

    // Sewing Manager
    Route::get('/dashboard/sewing',
        [SewingManagerController::class, 'index'])
        ->middleware('role:pipeline_manager,sewing_manager')
        ->name('dashboard.sewing');

    Route::get('/dashboard/sewing/performance',
        [SewingManagerController::class, 'performance'])
        ->middleware('role:pipeline_manager,sewing_manager')
        ->name('dashboard.sewing.performance');

    // ─── Staff Performance Report (pipeline manager only) ────
    Route::get('/reports/staff-performance',
        [StaffPerformanceController::class, 'index'])
        ->middleware('role:pipeline_manager')
        ->name('reports.staff-performance');

    // ─── History ──────────────────────────────────────────────
    Route::get('/history/{department?}',
        [HistoryController::class, 'index'])
        ->middleware('role:pipeline_manager,designer,printing_manager,sewing_manager')
        ->name('history.index');

    Route::get('/history/{department?}/export/xlsx',
        [HistoryController::class, 'exportXlsx'])
        ->middleware('role:pipeline_manager,designer,printing_manager,sewing_manager')
        ->name('history.export-xlsx');

    // ─── Orders CRUD ─────────────────────────────────────────
    Route::get('/orders/export/all-xlsx',
        [OrderController::class, 'exportAllXlsx'])
        ->middleware('role:pipeline_manager')
        ->name('orders.export.all-xlsx');

    // ─── Trash must be declared BEFORE Route::resource so that
    //     /orders/trash is not swallowed by the {order} wildcard.
    Route::get('/orders/trash',
        [OrderController::class, 'trash'])
        ->middleware('role:pipeline_manager')
        ->name('orders.trash');

    Route::patch('/orders/{id}/restore',
        [OrderController::class, 'restore'])
        ->middleware('role:pipeline_manager')
        ->name('orders.restore');

    Route::delete('/orders/{id}/force-delete',
        [OrderController::class, 'forceDelete'])
        ->middleware('role:pipeline_manager')
        ->name('orders.force-delete');

    // ─── Bulk import (PM only, must come before resource) ───────
    Route::get('/orders/import',
        [OrderImportController::class, 'create'])
        ->middleware('role:pipeline_manager')
        ->name('orders.import.create');

    Route::post('/orders/import',
        [OrderImportController::class, 'store'])
        ->middleware('role:pipeline_manager')
        ->name('orders.import.store');

    Route::get('/orders/import/template',
        [OrderImportController::class, 'template'])
        ->middleware('role:pipeline_manager')
        ->name('orders.import.template');

    // ─── Bulk actions (PM only, must come before resource) ──────
    Route::post('/orders/bulk',
        [BulkOrderController::class, 'handle'])
        ->middleware('role:pipeline_manager')
        ->name('orders.bulk');

    Route::resource('orders', OrderController::class);

    // ─── Order duplicate ─────────────────────────────────────
    Route::post('/orders/{order}/duplicate',
        [OrderController::class, 'duplicate'])
        ->middleware('role:pipeline_manager')
        ->name('orders.duplicate');

    // ─── Order exports ───────────────────────────────────────
    Route::get('/orders/{order}/export/pdf',
        [OrderController::class, 'exportPdf'])
        ->middleware('role:pipeline_manager,designer,printing_manager,sewing_manager,delivery_incharge')
        ->name('orders.export.pdf');

    Route::get('/orders/{order}/export/xlsx',
        [OrderController::class, 'exportXlsx'])
        ->middleware('role:pipeline_manager,designer,printing_manager,sewing_manager,delivery_incharge')
        ->name('orders.export.xlsx');

    // ─── Quill editor image upload ────────────────────────────
    Route::post('/orders/editor-image', [\App\Http\Controllers\OrderImageController::class, 'store'])
        ->middleware('role:pipeline_manager')
        ->name('orders.editor-image');

    // ─── Profile photo direct upload ──────────────────────────
    Route::post('/orders/profile-photo', [\App\Http\Controllers\OrderProfilePhotoController::class, 'store'])
        ->middleware('role:pipeline_manager')
        ->name('orders.profile-photo.upload');

    // Order attachment routes
    Route::get(
        '/orders/{order}/attachments/{attachment}/download',
        [OrderController::class, 'downloadAttachment']
    )->name('orders.attachments.download');

    Route::delete(
        '/orders/{order}/attachments/{attachment}',
        [OrderController::class, 'deleteAttachment']
    )->name('orders.attachments.delete');

    // ─── Production stage completion ─────────────────────────
    Route::patch('/production/{department}/{orderId}/complete',
        [ProductionController::class, 'complete'])
        ->middleware('role:pipeline_manager,designer,printing_manager,sewing_manager')
        ->name('production.complete');

    Route::patch('/production/{department}/{orderId}/start',
        [ProductionController::class, 'start'])
        ->middleware('role:pipeline_manager,designer,printing_manager,sewing_manager')
        ->name('production.start');

    Route::patch('/production/{order}/deliver',
        [ProductionController::class, 'deliver'])
        ->middleware('role:pipeline_manager,delivery_incharge')
        ->name('production.deliver');

    Route::patch('/production/{order}/save-challan',
        [ProductionController::class, 'saveChallan'])
        ->middleware('role:pipeline_manager,delivery_incharge')
        ->name('production.save-challan');

    Route::patch('/production/{order}/delivery-info',
        [ProductionController::class, 'setDeliveryInfo'])
        ->middleware('role:pipeline_manager')
        ->name('production.delivery-info');

    Route::patch('/production/{department}/{order}/reorder',
        [ProductionController::class, 'reorder'])
        ->middleware('role:pipeline_manager')
        ->name('production.reorder');

    // ─── Refreshment (games for designers) ───────────────────
    Route::get('/refreshment', [RefreshmentController::class, 'index'])
        ->middleware('role:pipeline_manager,designer')
        ->name('refreshment.index');

    // ─── Gantt / Schedule view ───────────────────────────────
    Route::get('/schedule/gantt', [GanttController::class, 'index'])
        ->middleware('role:pipeline_manager,designer')
        ->name('schedule.gantt');

    // ─── Users (pipeline manager only) ───────────────────────
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
        ->name('users.toggle-active');

    // ─── Custom Bill Generator (pipeline manager only) ────────
    Route::middleware('role:pipeline_manager')->group(function () {
        Route::get('/billing/dashboard',               [BillingDashboardController::class, 'index'])->name('billing.dashboard');
        Route::get('/billing',                              [CustomBillController::class, 'index'])  ->name('billing.index');
        Route::get('/billing/new',                         [CustomBillController::class, 'create']) ->name('billing.custom.create');
        Route::post('/billing',                            [CustomBillController::class, 'store'])  ->name('billing.custom.store');
        Route::get('/billing/{bill}/download',             [CustomBillController::class, 'download'])->name('billing.custom.download');
        Route::delete('/billing/{bill}',                   [CustomBillController::class, 'destroy'])->name('billing.custom.destroy');
    });

    // ─── Clients (pipeline manager only) ──────────────────────
    Route::get('/clients/autocomplete', [ClientController::class, 'autocomplete'])
        ->middleware('role:pipeline_manager')
        ->name('clients.autocomplete');
    Route::get('/clients/{client}/export/xlsx', [ClientController::class, 'exportXlsx'])
        ->middleware('role:pipeline_manager')
        ->name('clients.export.xlsx');
    Route::get('/clients/{client}/export/pdf', [ClientController::class, 'exportPdf'])
        ->middleware('role:pipeline_manager')
        ->name('clients.export.pdf');
    Route::resource('clients', ClientController::class)
        ->middleware('role:pipeline_manager');

    // ─── Client payments (pipeline manager only) ───────────────
    Route::post('/clients/{client}/payments', [ClientPaymentController::class, 'store'])
        ->middleware('role:pipeline_manager')
        ->name('clients.payments.store');
    Route::delete('/clients/{client}/payments/{payment}', [ClientPaymentController::class, 'destroy'])
        ->middleware('role:pipeline_manager')
        ->name('clients.payments.destroy');

    // ─── Bills (pipeline manager only) ────────────────────────
    Route::post('/orders/{order}/bill', [BillController::class, 'upsert'])
        ->middleware('role:pipeline_manager')
        ->name('orders.bill.upsert');
    Route::get('/orders/{order}/bill/pdf', [BillController::class, 'exportPdf'])
        ->middleware('role:pipeline_manager')
        ->name('orders.bill.pdf');

    // ─── Capacity Settings (pipeline manager only) ────────────
    Route::get('/capacity', [CapacityController::class, 'index'])->name('capacity.index');
    Route::put('/capacity', [CapacityController::class, 'update'])->name('capacity.update');

    // ─── Notifications ────────────────────────────────────────
    Route::get('/notifications',                                    [NotificationController::class, 'inbox'])->name('notifications.inbox');
    Route::get('/notifications/send',                              [NotificationController::class, 'create'])->name('notifications.create');
    Route::post('/notifications',                                  [NotificationController::class, 'store'])->name('notifications.store');
    Route::post('/notifications/mark-all-read',                    [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::get('/notifications/unread-count',                      [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/{notification}/read',              [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('/notifications/{notification}/reply',             [NotificationController::class, 'reply'])->name('notifications.reply');

    // ─── Color Codes ──────────────────────────────────────────
    // Read: both pipeline_manager and designer can view
    Route::get('/color-codes', [ColorCodeController::class, 'index'])
        ->middleware('role:pipeline_manager,designer')
        ->name('color-codes.index');

    // Pipeline manager: create / store / edit / update / delete
    Route::get('/color-codes/create', [ColorCodeController::class, 'create'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.create');

    Route::post('/color-codes', [ColorCodeController::class, 'store'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.store');

    Route::get('/color-codes/{colorCode}/edit', [ColorCodeController::class, 'edit'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.edit');

    Route::put('/color-codes/{colorCode}', [ColorCodeController::class, 'update'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.update');

    Route::delete('/color-codes/{colorCode}', [ColorCodeController::class, 'destroy'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.destroy');

    // Pipeline manager: approve / reject designer requests
    Route::post('/color-codes/{colorCode}/approve', [ColorCodeController::class, 'approve'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.approve');

    Route::post('/color-codes/{colorCode}/reject', [ColorCodeController::class, 'reject'])
        ->middleware('role:pipeline_manager')
        ->name('color-codes.reject');

    // Designer: request-based CRUD (needs PM approval)
    Route::get('/color-codes/request/create', [ColorCodeController::class, 'requestCreate'])
        ->middleware('role:designer')
        ->name('color-codes.request-create');

    Route::post('/color-codes/request', [ColorCodeController::class, 'requestStore'])
        ->middleware('role:designer')
        ->name('color-codes.request-store');

    Route::get('/color-codes/{colorCode}/request/edit', [ColorCodeController::class, 'requestEdit'])
        ->middleware('role:designer')
        ->name('color-codes.request-edit');

    Route::put('/color-codes/{colorCode}/request', [ColorCodeController::class, 'requestUpdate'])
        ->middleware('role:designer')
        ->name('color-codes.request-update');

    Route::post('/color-codes/{colorCode}/request-delete', [ColorCodeController::class, 'requestDestroy'])
        ->middleware('role:designer')
        ->name('color-codes.request-destroy');

});
