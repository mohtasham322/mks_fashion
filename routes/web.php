<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuilderController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');

// SEO (delete public/robots.txt so this route is used)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/shop', [CatalogController::class, 'shop'])->name('shop');
Route::get('/c/{category:slug}', [CatalogController::class, 'category'])->name('category');
Route::get('/p/{product:slug}', [CatalogController::class, 'product'])->name('product');

Route::controller(PageController::class)->group(function () {
    Route::get('/about', 'about')->name('about');
    Route::get('/services', 'services')->name('services');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/policies/{page:slug}', 'policy')->name('policy');
});

// Design builder (path chooser, garments, print-only) + bulk order / quote form
Route::get('/customize', BuilderController::class)->name('customize');
Route::view('/bulk-order', 'quotes.bulk-order')->name('bulk-order');

// Private artwork / proof files — signed, relative URLs only (App\Support\PrivateFiles)
Route::get('/files', [PrivateFileController::class, 'show'])->middleware('signed:relative')->name('files.show');

/*
|--------------------------------------------------------------------------
| Cart + checkout (COD / bank transfer)
|--------------------------------------------------------------------------
*/
Route::controller(CheckoutController::class)->group(function () {
    Route::get('/cart', 'cart')->name('cart');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::get('/checkout/complete/{order:number}', 'complete')->name('checkout.complete');
});

/*
|--------------------------------------------------------------------------
| Customer auth + account
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::get('/register', 'register')->name('register');
    Route::get('/forgot-password', 'forgotPassword')->name('password.request');
    Route::get('/reset-password/{token}', 'resetPassword')->name('password.reset');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('account')->controller(AccountController::class)->group(function () {
    Route::get('/', 'index')->name('account');
    Route::get('/orders', 'orders')->name('account.orders');
    Route::get('/orders/{order:number}', 'order')->name('account.order');
    Route::post('/orders/{order:number}/reorder', 'reorder')->name('account.reorder');
    Route::get('/quotes', 'quotes')->name('account.quotes');
    Route::get('/quotes/{quote:number}', 'quote')->name('account.quote');
    Route::get('/designs', 'designs')->name('account.designs');
    Route::delete('/designs/{design}', 'deleteDesign')->name('account.designs.delete');
    Route::get('/artwork', 'artwork')->name('account.artwork');
    Route::get('/profile', 'profile')->name('account.profile');
});

/*
|--------------------------------------------------------------------------
| Admin (Livewire screens arrive in Phase 5)
|--------------------------------------------------------------------------
*/
require __DIR__.'/admin.php';

/*
|--------------------------------------------------------------------------
| Old prototype URLs → new routes (bookmarks / shared links keep working)
|--------------------------------------------------------------------------
*/
Route::get('/index.html', fn () => redirect()->route('home', status: 301));
Route::get('/shop.html', fn () => redirect()->route('shop', request()->query(), 301));
Route::get('/category.html', fn () => request('slug')
    ? redirect()->route('category', request('slug'), 301)
    : redirect()->route('shop', status: 301));
Route::get('/product.html', fn () => request('slug')
    ? redirect()->route('product', array_filter(['product' => request('slug'), 'color' => request('color')]), 301)
    : redirect()->route('shop', status: 301));
Route::get('/policy.html', fn () => redirect()->route('policy', request('doc', 'shipping'), 301));
foreach (['about', 'services', 'faq', 'contact', 'customize', 'bulk-order', 'cart', 'checkout'] as $old) {
    Route::get("/{$old}.html", fn () => redirect()->route($old, request()->query(), 301));
}
Route::get('/account.html', fn () => redirect()->route('account', status: 301));
Route::get('/admin/{page}.html', fn () => redirect()->route('admin.dashboard', status: 301))->where('page', '[a-z-]+');

// TEMPORARY — signed-URL diagnostic for the Livewire preview 401. Staff only. Delete after use.
// Open /admin/_diag/signed while signed in as staff.
Route::middleware(['auth', 'staff'])->prefix('admin/_diag')->group(function () {
    Route::get('/signed', function () {
        $png = \Illuminate\Support\Facades\URL::temporarySignedRoute('diag.signed.check', now()->addMinutes(10), ['file' => 'test.png'], false);
        $txt = \Illuminate\Support\Facades\URL::temporarySignedRoute('diag.signed.check', now()->addMinutes(10), ['file' => 'test.txt'], false);

        return response("<p><a href=\"{$png}\">Test .png URL</a></p><p><a href=\"{$txt}\">Test .txt URL</a></p>");
    });
    Route::get('/check/{file}', fn (string $file) => response()->json([
        'file' => $file,
        'valid_relative_signature' => request()->hasValidRelativeSignature(),
        'path_seen_by_laravel' => '/'.request()->path(),
        'QUERY_STRING' => request()->server('QUERY_STRING'),
        'REQUEST_URI' => request()->server('REQUEST_URI'),
        'query_params' => request()->query(),
        'server_time' => now()->timestamp,
        'server_software' => request()->server('SERVER_SOFTWARE'),
        'via_cdn' => request()->header('cf-ray') ? 'cloudflare' : (request()->header('via') ?: null),
    ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))->where('file', '.*')->name('diag.signed.check');
});
