<?php

use App\Http\Controllers\AuthController;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin (/admin) — Livewire screens. Each route checks the staff permission
| (Gate per App\Enums\Permission); every Livewire component re-checks it on
| each request (App\Livewire\Admin\Concerns\AdminComponent).
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'adminLogin'])->name('login');

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        // Thumbnails for files picked but not yet saved (replaces Livewire's signed preview URL).
        Route::get('/upload-preview/{token}', \App\Http\Controllers\UploadPreviewController::class)->where('token', '[A-Za-z0-9_-]+')->name('upload-preview');

        Route::middleware('can:orders')->group(function () {
            Route::view('/orders', 'admin.orders.index')->name('orders');
            Route::get('/orders/{order:number}', fn (Order $order) => view('admin.orders.show', compact('order')))->name('orders.show');
            Route::view('/production', 'admin.production')->name('production');
        });

        Route::middleware('can:quotes')->group(function () {
            Route::view('/quotes', 'admin.quotes.index')->name('quotes');
            Route::get('/quotes/{quote:number}', fn (Quote $quote) => view('admin.quotes.show', compact('quote')))->name('quotes.show');
        });

        Route::view('/artwork', 'admin.artwork')->middleware('can:artwork')->name('artwork');

        Route::middleware('can:customers')->group(function () {
            Route::view('/customers', 'admin.customers.index')->name('customers');
            Route::get('/customers/{customer}', function (User $customer) {
                abort_if($customer->role !== null, 404);

                return view('admin.customers.show', compact('customer'));
            })->name('customers.show');
        });

        Route::middleware('can:products')->group(function () {
            Route::view('/products', 'admin.products.index')->name('products');
            Route::view('/products/create', 'admin.products.edit', ['product' => null])->name('products.create');
            Route::get('/products/{product}/edit', fn (Product $product) => view('admin.products.edit', compact('product')))->name('products.edit');
            Route::view('/categories', 'admin.categories')->name('categories');
            Route::view('/inventory', 'admin.inventory')->name('inventory');
            Route::view('/reviews', 'admin.reviews')->name('reviews');
        });

        Route::middleware('can:pricing')->group(function () {
            Route::view('/pricing', 'admin.pricing')->name('pricing');
            Route::view('/print-services', 'admin.print-services')->name('print-services');
        });

        Route::view('/discounts', 'admin.discounts')->middleware('can:discounts')->name('discounts');
        Route::view('/content', 'admin.content')->middleware('can:content')->name('content');
        Route::view('/messages', 'admin.messages')->middleware('can:customers')->name('messages');
        Route::view('/settings', 'admin.settings')->middleware('can:settings')->name('settings');
    });
});
