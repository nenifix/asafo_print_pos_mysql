<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CrmController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\MaterialController as AdminMaterialController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\ExpressPayPaymentController;
use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Services\AnalyticsService;
use App\Services\BirthdayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::match(['get', 'post'], '/payments/expresspay/return', [ExpressPayPaymentController::class, 'callback'])->name('expresspay.callback');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'role:admin,developer'])->group(function () {
    Route::post('/admin/logout', [AdminAuthController::class, 'destroy'])->name('admin.logout');
    Route::get('/admin', function (BirthdayService $birthdays) {
        return view('backend', [
            'frontendUrl' => config('app.frontend_url'),
            'stats' => ['Products' => Product::count(), 'Print prices' => Material::count(), 'Clients' => Client::count(), 'Orders' => Order::count()],
            'birthdays' => $birthdays->upcoming(7),
            'emailDeliveryReady' => config('mail.default') !== 'log',
        ]);
    })->name('backend');
    Route::resource('/admin/materials', AdminMaterialController::class)->except('show')->names('admin.materials');
    Route::resource('/admin/products', AdminProductController::class)->except('show')->names('admin.products');
    Route::get('/admin/crm', [CrmController::class, 'index'])->name('admin.crm');
    Route::post('/admin/crm', [CrmController::class, 'store'])->name('admin.crm.store');
    Route::get('/admin/analytics', function () {
        $orders = Order::count();

        return view('admin.analytics', ['orders' => $orders, 'revenue' => Order::where('payment_status', 'paid')->sum('total_amount'), 'clients' => Client::count(), 'average' => $orders ? Order::avg('total_amount') : 0, 'topClients' => Client::withCount('orders')->withSum('orders', 'total_amount')->orderByDesc('orders_sum_total_amount')->limit(10)->get()]);
    })->name('admin.analytics');
    Route::get('/admin/analytics/live', fn (AnalyticsService $analytics) => response()->json($analytics->snapshot()))->name('admin.analytics.live');
    Route::get('/admin/records', function () {
        return view('admin.records', ['orders' => Order::with('client')->latest()->limit(100)->get(), 'clients' => Client::withCount('orders')->withSum('orders', 'total_amount')->latest()->limit(100)->get()]);
    })->name('admin.records');
    Route::patch('/admin/clients/{client}/birthday', function (Request $request, Client $client) {
        $data = $request->validate(['date_of_birth' => ['nullable', 'date', 'before_or_equal:today']]);
        $client->update($data);

        return back()->with('status', "Birthday updated for {$client->name}.");
    })->name('admin.clients.birthday');
    Route::get('/admin/integrations', [IntegrationController::class, 'edit'])->middleware('role:developer')->name('admin.integrations');
    Route::put('/admin/integrations', [IntegrationController::class, 'update'])->middleware('role:developer')->name('admin.integrations.update');
    Route::post('/admin/integrations/test-ai', [IntegrationController::class, 'testAi'])->middleware('role:developer')->name('admin.integrations.test-ai');
    Route::post('/admin/integrations/test-telegram', [IntegrationController::class, 'testTelegram'])->middleware('role:developer')->name('admin.integrations.test-telegram');
    Route::post('/admin/integrations/test-lm-studio', [IntegrationController::class, 'testLmStudio'])->middleware('role:developer')->name('admin.integrations.test-lm-studio');
    Route::post('/admin/integrations/test-ollama', [IntegrationController::class, 'testOllama'])->middleware('role:developer')->name('admin.integrations.test-ollama');
    Route::post('/admin/integrations/test-llama-cpp', [IntegrationController::class, 'testLlamaCpp'])->middleware('role:developer')->name('admin.integrations.test-llama-cpp');
    Route::resource('/admin/users', AdminUserController::class)->except('show')->middleware('role:developer')->names('admin.users');
});

Route::get('/{path}', function () {
    $index = public_path('app/index.html');
    abort_unless(is_file($index), 404);

    return response()->file($index);
})->where('path', '^(?!api(?:/|$)|admin(?:/|$)|payments(?:/|$)|up$|app(?:/|$)).+');
