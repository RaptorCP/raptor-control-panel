<?php
use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Raptor\Shop\{StoreController,AdminController,WebhookController};
use Pterodactyl\Http\Middleware\{AdminAuthenticate,RequireTwoFactorAuthentication,VerifyCsrfToken};
Route::prefix('shop')->group(function(){
    Route::get('/',[StoreController::class,'index'])->name('raptor.shop');
    Route::get('/basket',[StoreController::class,'basket']);
    Route::post('/basket',[StoreController::class,'add'])->middleware('throttle:30,1');
    Route::post('/basket/remove/{index}',[StoreController::class,'remove'])->whereNumber('index');
    Route::post('/basket/coupon',[StoreController::class,'coupon'])->middleware('throttle:15,1');
    Route::middleware(['guest','throttle:10,1'])->group(function(){Route::get('/register',[StoreController::class,'registerForm']);Route::post('/register',[StoreController::class,'register']);});
    Route::middleware(['auth',RequireTwoFactorAuthentication::class])->group(function(){
        Route::post('/checkout',[StoreController::class,'checkout'])->middleware('throttle:6,1');
        Route::get('/orders',[StoreController::class,'orders']);Route::get('/orders/{id}',[StoreController::class,'show'])->whereUuid('id');
        Route::get('/orders/{id}/status',[StoreController::class,'liveStatus'])
            ->whereUuid('id')->middleware('throttle:60,1');
        Route::post('/orders/{id}/pay',[StoreController::class,'pay'])->whereUuid('id')->middleware('throttle:6,1');
        Route::post('/orders/{id}/cancel',[StoreController::class,'cancel'])->whereUuid('id');
        Route::get('/invoices/{id}',[StoreController::class,'invoice'])->whereNumber('id');
    });
    // Raptor category slug URLs: explicit path also supports reserved category names.
    Route::get('/category/{categorySlug}',[StoreController::class,'categoryBySlug']);
    Route::get('/{categorySlug}',[StoreController::class,'categoryBySlug'])->where('categorySlug','(?!(?:basket|register|orders|invoices|checkout|hooks|category)$)[^/]+');
    Route::post('/hooks/{provider}/{mode}',WebhookController::class)->whereIn('provider',['stripe','paypal'])->whereIn('mode',['sandbox','live'])->withoutMiddleware(VerifyCsrfToken::class)->middleware('throttle:240,1');
});
Route::prefix('admin/raptor/shop')->middleware(['auth',RequireTwoFactorAuthentication::class,AdminAuthenticate::class])->group(function(){
    
    Route::get('/invoices',[
        \Pterodactyl\Http\Controllers\Raptor\Shop\InvoiceAdminController::class,
        'index'
    ])->name('admin.raptor.shop.invoices');

    Route::get('/invoices/{id}',[
        \Pterodactyl\Http\Controllers\Raptor\Shop\InvoiceAdminController::class,
        'show'
    ])->whereNumber('id')->name('admin.raptor.shop.invoice');

    Route::get('/email-templates',[\Pterodactyl\Http\Controllers\Raptor\Shop\EmailTemplateController::class,'index']);
    Route::post('/email-templates',[\Pterodactyl\Http\Controllers\Raptor\Shop\EmailTemplateController::class,'save'])->middleware('throttle:10,1');
    Route::get('/{section?}',[AdminController::class,'index'])->where('section','settings|categories|products|coupons|payments|customers');
    Route::get('/import',[\Pterodactyl\Http\Controllers\Raptor\Shop\ImportController::class,'index']);
    Route::post('/import',[\Pterodactyl\Http\Controllers\Raptor\Shop\ImportController::class,'store']);
    Route::get('/products/{id}/options',[\Pterodactyl\Http\Controllers\Raptor\Shop\OptionsController::class,'edit'])->whereNumber('id');
    Route::post('/products/{id}/options',[\Pterodactyl\Http\Controllers\Raptor\Shop\OptionsController::class,'save'])->whereNumber('id');
    Route::post('/products/order',[AdminController::class,'saveCatalogueOrder']);
    Route::post('/categories/{id}/delete',[\Pterodactyl\Http\Controllers\Raptor\Shop\CategoryController::class,'destroy'])->whereNumber('id');
    Route::post('/categories/order',[AdminController::class,'saveCatalogueOrder']);
    Route::post('/products/bulk',[AdminController::class,'bulkProducts']);
    Route::post('/settings',[AdminController::class,'settings']);Route::post('/categories',[AdminController::class,'category']);Route::post('/products',[AdminController::class,'product']);Route::post('/coupons',[AdminController::class,'coupon']);
    Route::post('/customers/{user}/credit',[AdminController::class,'credit'])->whereNumber('user');Route::post('/customers/{user}/ban',[AdminController::class,'ban'])->whereNumber('user');Route::post('/bans/{id}/revoke',[AdminController::class,'unban'])->whereNumber('id');Route::post('/orders/{id}/action',[AdminController::class,'action'])->whereNumber('id');
});
