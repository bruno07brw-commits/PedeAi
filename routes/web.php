<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDeliveryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CourierAuthController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreStatusController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCourier;
use Illuminate\Support\Facades\Route;

// Vitrine
Route::get('/', [MenuController::class, 'index'])->name('home');

// Situação da loja (consultada pela vitrine a cada minuto)
Route::get('/loja/status', [StoreStatusController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('store.status');

// Checkout: prévia de valores/cupom e criação do pedido
Route::post('/cupom/validar', [CheckoutController::class, 'quote'])
    ->middleware('throttle:30,1')
    ->name('checkout.quote');

Route::post('/pedidos', [OrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('orders.store');

// Acompanhamento pelo cliente (só com o token secreto do pedido)
Route::get('/acompanhar/{token}', [OrderTrackingController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('tracking.show');

Route::get('/acompanhar/{token}/status', [OrderTrackingController::class, 'status'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('tracking.status');

Route::post('/acompanhar/{token}/pagamento/simular', [PaymentController::class, 'simulate'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:10,1')
    ->name('tracking.pay.simulate');

// Painel do entregador
Route::prefix('entregador')->name('courier.')->group(function () {
    Route::get('/login', [CourierAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CourierAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.submit');

    Route::get('/cadastro', [CourierAuthController::class, 'showRegister'])->name('register');
    Route::post('/cadastro', [CourierAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.submit');

    Route::middleware(EnsureUserIsCourier::class)->group(function () {
        Route::get('/', [DeliveryController::class, 'index'])->name('dashboard');
        Route::get('/historico', [DeliveryController::class, 'history'])->name('history');
        Route::post('/disponibilidade', [DeliveryController::class, 'toggleAvailability'])->name('availability');

        Route::post('/entregas/{delivery}/aceitar', [DeliveryController::class, 'accept'])
            ->whereNumber('delivery')->name('deliveries.accept');
        Route::post('/entregas/{delivery}/retirar', [DeliveryController::class, 'pickup'])
            ->whereNumber('delivery')->name('deliveries.pickup');
        Route::post('/entregas/{delivery}/concluir', [DeliveryController::class, 'complete'])
            ->whereNumber('delivery')->name('deliveries.complete');

        Route::post('/sair', [CourierAuthController::class, 'logout'])->name('logout');
    });
});

// Painel do restaurante
Route::prefix('admin')->name('admin.')->group(function () {
    // Login (público, com limite de tentativas)
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.submit');

    // Área protegida: exige login e permissão de administrador
    Route::middleware(['throttle:60,1', EnsureUserIsAdmin::class])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->name('home');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Gerenciamento de produtos
        Route::prefix('produtos')->name('products.')->group(function () {
            Route::get('/', [ProductController::class, 'index'])
                ->name('index');

            Route::get('/novo', [ProductController::class, 'create'])
                ->name('create');

            Route::post('/', [ProductController::class, 'store'])
                ->name('store');

            Route::get('/{product}/editar', [ProductController::class, 'edit'])
                ->whereNumber('product')
                ->name('edit');

            Route::put('/{product}', [ProductController::class, 'update'])
                ->whereNumber('product')
                ->name('update');

            Route::patch('/{product}/disponibilidade', [ProductController::class, 'toggle'])
                ->whereNumber('product')
                ->name('toggle');
        });

        // Gerenciamento de categorias
        Route::prefix('categorias')->name('categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])
                ->name('index');

            Route::post('/', [CategoryController::class, 'store'])
                ->name('store');

            Route::put('/{category}', [CategoryController::class, 'update'])
                ->whereNumber('category')
                ->name('update');

            Route::patch('/{category}/disponibilidade', [CategoryController::class, 'toggle'])
                ->whereNumber('category')
                ->name('toggle');
        });

        Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/atualizacoes', [OrderController::class, 'updates'])
            ->name('orders.updates');
        Route::get('/pedidos/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::patch('/pedidos/{order}/status', [OrderController::class, 'updateStatus'])->whereNumber('order')->name('orders.status');

        // Pagamentos
        Route::patch('/pedidos/{order}/pagamento/confirmar', [PaymentController::class, 'confirm'])
            ->whereNumber('order')->name('payments.confirm');
        Route::patch('/pedidos/{order}/pagamento/reembolsar', [PaymentController::class, 'refund'])
            ->whereNumber('order')->name('payments.refund');

        // Entregas e entregadores
        Route::get('/entregas', [AdminDeliveryController::class, 'index'])->name('deliveries.index');
        Route::post('/pedidos/{order}/entrega', [AdminDeliveryController::class, 'publish'])
            ->whereNumber('order')->name('deliveries.publish');
        Route::delete('/pedidos/{order}/entrega', [AdminDeliveryController::class, 'withdraw'])
            ->whereNumber('order')->name('deliveries.withdraw');
        Route::patch('/pedidos/{order}/entrega/liberar', [AdminDeliveryController::class, 'release'])
            ->whereNumber('order')->name('deliveries.release');

        Route::patch('/entregadores/{courier}/aprovar', [AdminDeliveryController::class, 'approveCourier'])
            ->whereNumber('courier')->name('couriers.approve');
        Route::patch('/entregadores/{courier}/bloquear', [AdminDeliveryController::class, 'blockCourier'])
            ->whereNumber('courier')->name('couriers.block');

        // Loja: configurações, horários e abertura/fechamento
        Route::prefix('loja')->name('store.')->group(function () {
            Route::get('/configuracoes', [StoreController::class, 'settings'])->name('settings');
            Route::put('/configuracoes', [StoreController::class, 'updateSettings'])->name('settings.update');

            Route::get('/horarios', [StoreController::class, 'hours'])->name('hours');
            Route::put('/horarios', [StoreController::class, 'updateHours'])->name('hours.update');
            Route::post('/horarios/especiais', [StoreController::class, 'storeSpecial'])->name('special.store');
            Route::delete('/horarios/especiais/{special}', [StoreController::class, 'destroySpecial'])
                ->whereNumber('special')->name('special.destroy');

            Route::post('/alternar', [StoreController::class, 'toggle'])->name('toggle');
            Route::patch('/modo', [StoreController::class, 'updateMode'])->name('mode');
        });
    });
});
