<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionAccountController;
use App\Http\Controllers\DivisionTaskController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WeddingController;
use App\Http\Controllers\WeddingDivisionController;
use App\Http\Controllers\WeddingInventoryItemController;
use App\Http\Controllers\WeddingTaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/dashboard')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/login/verify', [TwoFactorController::class, 'show'])->name('login.verify');
    Route::post('/login/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('login.verify.store');
    Route::post('/login/verify/resend', [TwoFactorController::class, 'resend'])->middleware('throttle:1,1')->name('login.verify.resend');
    Route::get('/auth/google/redirect', [SocialiteController::class, 'redirectToProvider'])->name('auth.redirect');
    Route::get('/auth/google/callback', [SocialiteController::class, 'callback'])->name('auth.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::prefix('admin')->group(function () {
        // 1. Dashboard
        Route::middleware('access:dashboard')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/monthly-export', [DashboardController::class, 'exportMonthlyCsv'])->name('dashboard.monthly-export');
        });

        // 2. Pesanan (Orders)
        Route::middleware('access:orders')->group(function () {
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/export', [OrderController::class, 'exportXlsx'])->name('orders.export');
            Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
            Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
            Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
            Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
        });

        // 3. Event Wedding
        Route::middleware('access:weddings')->group(function () {
            Route::get('/weddings', [WeddingController::class, 'index'])->name('weddings.index');
            Route::get('/weddings/{weddingEvent}', [WeddingController::class, 'show'])->name('weddings.show');
            Route::put('/weddings/{weddingEvent}', [WeddingController::class, 'update'])->name('weddings.update');
            Route::scopeBindings()->group(function () {
                Route::post('/weddings/{weddingEvent}/divisions', [WeddingDivisionController::class, 'store'])->name('weddings.divisions.store');
                Route::put('/weddings/{weddingEvent}/divisions/{division}', [WeddingDivisionController::class, 'update'])->name('weddings.divisions.update');
                Route::delete('/weddings/{weddingEvent}/divisions/{division}', [WeddingDivisionController::class, 'destroy'])->name('weddings.divisions.destroy');
                Route::post('/weddings/{weddingEvent}/tasks', [WeddingTaskController::class, 'store'])->name('weddings.tasks.store');
                Route::put('/weddings/{weddingEvent}/tasks/{task}', [WeddingTaskController::class, 'update'])->name('weddings.tasks.update');
                Route::patch('/weddings/{weddingEvent}/tasks/{task}/checklist', [WeddingTaskController::class, 'updateChecklist'])->name('weddings.tasks.checklist');
                Route::delete('/weddings/{weddingEvent}/tasks/{task}', [WeddingTaskController::class, 'destroy'])->name('weddings.tasks.destroy');
                Route::post('/weddings/{weddingEvent}/inventory-items', [WeddingInventoryItemController::class, 'store'])->name('weddings.inventory-items.store');
                Route::put('/weddings/{weddingEvent}/inventory-items/{inventoryItem}', [WeddingInventoryItemController::class, 'update'])->name('weddings.inventory-items.update');
                Route::patch('/weddings/{weddingEvent}/inventory-items/{inventoryItem}/checklist', [WeddingInventoryItemController::class, 'updateChecklist'])->name('weddings.inventory-items.checklist');
                Route::patch('/weddings/{weddingEvent}/inventory-items/checklist', [WeddingInventoryItemController::class, 'updateChecklistBatch'])->name('weddings.inventory-items.checklist.batch');
                Route::delete('/weddings/{weddingEvent}/inventory-items/{inventoryItem}', [WeddingInventoryItemController::class, 'destroy'])->name('weddings.inventory-items.destroy');
            });
        });

        // 3b. Tugas & Persiapan Divisi
        Route::middleware('access:tasks')->group(function () {
            Route::get('/tasks', [DivisionTaskController::class, 'index'])->name('tasks.index');
            Route::get('/tasks/offline-snapshot', [DivisionTaskController::class, 'offlineSnapshot'])->name('tasks.offline-snapshot');
            Route::post('/tasks/offline-sync', [DivisionTaskController::class, 'offlineSync'])->name('tasks.offline-sync');
            Route::get('/tasks/create', [DivisionTaskController::class, 'create'])->name('tasks.create');
            Route::post('/tasks', [DivisionTaskController::class, 'store'])->name('tasks.store');
            Route::patch('/tasks/wedding-task/{weddingTask}', [DivisionTaskController::class, 'toggleWeddingTask'])->name('tasks.wedding-task.toggle');
            Route::patch('/tasks/wedding-inventory/batch', [DivisionTaskController::class, 'updateWeddingInventoryBatch'])->name('tasks.wedding-inventory.batch');
            Route::get('/tasks/{divisionTask}', [DivisionTaskController::class, 'show'])->name('tasks.show');
            Route::get('/tasks/{divisionTask}/edit', [DivisionTaskController::class, 'edit'])->name('tasks.edit');
            Route::put('/tasks/{divisionTask}', [DivisionTaskController::class, 'update'])->name('tasks.update');
            Route::delete('/tasks/{divisionTask}', [DivisionTaskController::class, 'destroy'])->name('tasks.destroy');
            Route::patch('/tasks/{divisionTask}/progress', [DivisionTaskController::class, 'updateProgress'])->name('tasks.progress');
            Route::post('/tasks/{divisionTask}/items', [DivisionTaskController::class, 'storeItem'])->name('tasks.items.store');
            Route::delete('/tasks/{divisionTask}/items/{item}', [DivisionTaskController::class, 'destroyItem'])->name('tasks.items.destroy');
        });

        // 4. Pelanggan (Customers)
        Route::middleware('access:customers')->group(function () {
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        });

        // 5. Menu & Paket Catering
        Route::middleware('access:menus')->group(function () {
            Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
            Route::post('/menus', [MenuController::class, 'storeMenu'])->name('menus.store');
            Route::put('/menus/{menu}', [MenuController::class, 'updateMenu'])->name('menus.update');
            Route::delete('/menus/{menu}', [MenuController::class, 'destroyMenu'])->name('menus.destroy');
            Route::post('/packages', [MenuController::class, 'storePackage'])->name('packages.store');
            Route::put('/packages/{package}', [MenuController::class, 'updatePackage'])->name('packages.update');
            Route::delete('/packages/{package}', [MenuController::class, 'destroyPackage'])->name('packages.destroy');
        });

        // 6. Pembayaran (Payments)
        Route::middleware('access:payments')->group(function () {
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
            Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
            Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
        });

        // 7. Laporan (Reports)
        Route::middleware('access:reports')->group(function () {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [ReportController::class, 'exportXlsx'])->name('reports.export');
        });

        // 8. Akun & Hak Akses Divisi (Khusus Admin)
        Route::middleware('access:admin')->group(function () {
            Route::get('/divisions', [DivisionAccountController::class, 'index'])->name('divisions.index');
            Route::get('/divisions/create', [DivisionAccountController::class, 'create'])->name('divisions.create');
            Route::post('/divisions', [DivisionAccountController::class, 'store'])->name('divisions.store');
            Route::get('/divisions/{division}/edit', [DivisionAccountController::class, 'edit'])->name('divisions.edit');
            Route::put('/divisions/{division}', [DivisionAccountController::class, 'update'])->name('divisions.update');
            Route::patch('/divisions/{division}/toggle-status', [DivisionAccountController::class, 'toggleStatus'])->name('divisions.toggle-status');
            Route::patch('/divisions/{division}/approve', [DivisionAccountController::class, 'approve'])->name('divisions.approve');
            Route::patch('/divisions/{division}/reject', [DivisionAccountController::class, 'reject'])->name('divisions.reject');
            Route::delete('/divisions/{division}', [DivisionAccountController::class, 'destroy'])->name('divisions.destroy');
        });
    });
});
