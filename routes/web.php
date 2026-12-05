<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Customer;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentFileController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceImageController;
use App\Http\Controllers\Technician;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(['auth', 'active'])->group(function () {
    // Arahkan ke dashboard sesuai ROLE
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->role->homeRoute()))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');

    // Foto privat (otorisasi via policy) & unggah foto
    Route::get('/files/images/{image}', [ServiceImageController::class, 'show'])->whereNumber('image')->name('images.show');
    // File bukti pembayaran & QR (privat; otorisasi dilakukan di controller)
    Route::get('/files/payment-proofs/{payment}', [PaymentFileController::class, 'proof'])->whereNumber('payment')->name('files.payment-proof');
    Route::get('/files/payment-channels/{channel}/qr', [PaymentFileController::class, 'channelQr'])->whereNumber('channel')->name('files.channel-qr');
    Route::post('/service-orders/{order}/images', [ServiceImageController::class, 'store'])
        ->middleware('throttle:uploads')->name('images.store');

    // ===================== CUSTOMER =====================
    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/', [Customer\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('devices', Customer\DeviceController::class)->except('show')->whereNumber('device');
        Route::get('/service-orders', [Customer\ServiceOrderController::class, 'index'])->name('service-orders.index');
        Route::get('/service-orders/create', [Customer\ServiceRequestController::class, 'create'])->name('service-orders.create');
        Route::post('/service-orders', [Customer\ServiceOrderController::class, 'store'])->middleware('throttle:uploads')->name('service-orders.store');
        // Tagihan (yang harus dibayar) & Pembayaran (riwayat)
        Route::get('/bills', [Customer\BillController::class, 'index'])->name('bills.index');
        Route::get('/bills/{ticket}', [Customer\BillController::class, 'show'])->name('bills.show');
        Route::get('/payments', [Customer\PaymentHistoryController::class, 'index'])->name('payments.index');
        Route::get('/tracking/{ticket}', [Customer\TrackingController::class, 'show'])->name('tracking.show');
        Route::post('/tracking/{ticket}/estimates/{estimate}', [Customer\EstimateController::class, 'respond'])->whereNumber('estimate')->name('estimates.respond');
        // Pembayaran manual: pelanggan mengunggah bukti, admin memverifikasi
        Route::post('/tracking/{ticket}/payments', [Customer\PaymentProofController::class, 'store'])->middleware('throttle:6,1')->name('payments.proof');
        Route::post('/tracking/{ticket}/review', [Customer\ReviewController::class, 'store'])->name('reviews.store');
    });

    // ===================== ADMIN =====================
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('customers', Admin\CustomerController::class)->except(['show', 'destroy'])->whereNumber('customer');
        Route::post('customers/{customer}/link-user', [Admin\CustomerController::class, 'linkUser'])->whereNumber('customer')->name('customers.link-user');
        Route::resource('technicians', Admin\TechnicianController::class)->except(['show', 'destroy'])->whereNumber('technician');

        foreach (['categories' => Admin\CategoryController::class, 'brands' => Admin\BrandController::class, 'service-types' => Admin\ServiceTypeController::class] as $uri => $ctl) {
            Route::get($uri, [$ctl, 'index'])->name($uri.'.index');
            Route::post($uri, [$ctl, 'store'])->name($uri.'.store');
            Route::put($uri.'/{id}', [$ctl, 'update'])->whereNumber('id')->name($uri.'.update');
            Route::patch($uri.'/{id}/toggle', [$ctl, 'toggle'])->whereNumber('id')->name($uri.'.toggle');
            Route::delete($uri.'/{id}', [$ctl, 'destroy'])->whereNumber('id')->name($uri.'.destroy');
        }

        Route::get('service-orders', [Admin\ServiceOrderController::class, 'index'])->name('service-orders.index');
        Route::get('service-orders/create', [Admin\ServiceOrderController::class, 'create'])->name('service-orders.create');
        Route::post('service-orders', [Admin\ServiceOrderController::class, 'store'])->middleware('throttle:uploads')->name('service-orders.store');
        Route::get('service-orders/{order}', [Admin\ServiceOrderController::class, 'show'])->name('service-orders.show');
        Route::get('service-orders/{order}/receipt', [Admin\ServiceOrderController::class, 'receipt'])->name('service-orders.receipt');
        Route::post('service-orders/{order}/status', [Admin\ServiceOrderController::class, 'status'])->name('service-orders.status');
        Route::post('service-orders/{order}/assign', [Admin\ServiceOrderController::class, 'assign'])->name('service-orders.assign');
        Route::post('service-orders/{order}/estimates/{estimate}/offline', [Admin\ServiceOrderController::class, 'respondOffline'])->whereNumber('estimate')->name('service-orders.estimates.offline');

        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [Admin\PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
        Route::post('payments/{payment}/approve', [Admin\PaymentController::class, 'approve'])->whereNumber('payment')->name('payments.approve');
        Route::post('payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->whereNumber('payment')->name('payments.reject');

        // Metode pembayaran (rekening / e-wallet / QRIS / bayar di toko)
        Route::get('payment-channels', [Admin\PaymentChannelController::class, 'index'])->name('payment-channels.index');
        Route::post('payment-channels', [Admin\PaymentChannelController::class, 'store'])->middleware('throttle:20,1')->name('payment-channels.store');
        Route::put('payment-channels/{channel}', [Admin\PaymentChannelController::class, 'update'])->whereNumber('channel')->name('payment-channels.update');
        Route::patch('payment-channels/{channel}/toggle', [Admin\PaymentChannelController::class, 'toggle'])->whereNumber('channel')->name('payment-channels.toggle');
        Route::delete('payment-channels/{channel}', [Admin\PaymentChannelController::class, 'destroy'])->whereNumber('channel')->name('payment-channels.destroy');

        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/csv', [Admin\ReportController::class, 'csv'])->name('reports.csv');
    });

    // ===================== TECHNICIAN =====================
    Route::middleware('role:technician')->prefix('technician')->name('technician.')->group(function () {
        Route::get('/', [Technician\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/tasks', [Technician\TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{order}', [Technician\TaskController::class, 'show'])->name('tasks.show');
        Route::post('/tasks/{order}/diagnostics', [Technician\DiagnosticController::class, 'store'])->name('diagnostics.store');
        Route::post('/tasks/{order}/estimates', [Technician\DiagnosticController::class, 'estimate'])->name('estimates.store');
        Route::post('/tasks/{order}/progress', [Technician\ProgressController::class, 'update'])->name('progress.update');
    });

    // ===================== OWNER (read-only) =====================
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/', [Owner\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports', [Owner\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/csv', [Owner\ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/orders/{order}', [Owner\ReportController::class, 'show'])->name('orders.show');
    });
});

require __DIR__.'/auth.php';
