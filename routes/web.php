<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\UserFeatureController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\AdminFeatureController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\SupportController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');

Route::get('/inspect', [PlatformController::class, 'inspect'])->name('inspect');
Route::get('/marketplace', [PlatformController::class, 'marketplace'])->name('marketplace');
Route::get('/marketplace/product/{product}', [PlatformController::class, 'showProduct'])->name('marketplace.product');
Route::get('/rewards', [PlatformController::class, 'rewards'])->name('rewards');
Route::get('/locations', [PlatformController::class, 'locations'])->name('locations');
Route::get('/about', [PlatformController::class, 'about'])->name('about');
Route::view('/instant-repair', 'pages.instant-repair')->name('instant-repair');
Route::view('/support', 'pages.support')->name('support');
Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.send');
Route::get('/community', [PlatformController::class, 'community'])->name('community');
Route::get('/members/{user}', [PlatformController::class, 'member'])->name('community.member');
Route::post('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

/*
|--------------------------------------------------------------------------
| Guest routes (only for logged-out visitors)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::get('/email/verify', fn () => view('auth.verify-email'))->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect()->route('dashboard');
})->middleware(['auth','signed'])->name('verification.verify');
Route::post('/email/verification-notification', function (\Illuminate\Http\Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', __('ui.verification_link_sent'));
})->middleware(['auth','throttle:6,1'])->name('verification.send');

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {

    Route::post('/logout', LogoutController::class)->name('logout');

    Route::middleware('verified')->group(function () {

    // Send each role to its own dashboard
    Route::get('/dashboard', function () {
        return redirect()->route(match (auth()->user()->role) {
            'admin'      => 'admin.dashboard',
            'technician' => 'technician.dashboard',
            default      => 'user.dashboard',
        });
    })->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | Regular users
    |----------------------------------------------------------------------
    */
    Route::middleware('role:user')->prefix('user')->name('user.')->group(function () {
        Route::get('/dashboard', [UserFeatureController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [UserFeatureController::class, 'profileEdit'])->name('profile.edit');
        Route::put('/profile', [UserFeatureController::class, 'profileUpdate'])->name('profile.update');
        Route::post('/inspections', [UserFeatureController::class, 'inspectionStore'])->name('inspections.store');
        Route::post('/inspections/{submission}/retry-ai', [UserFeatureController::class, 'inspectionRetry'])->name('inspections.retry');
        Route::delete('/inspections/{submission}', [UserFeatureController::class, 'inspectionDestroy'])->name('inspections.destroy');
        Route::get('/inspections', [UserFeatureController::class, 'inspections'])->name('inspections');
        Route::get('/inspections/{submission}', [UserFeatureController::class, 'inspectionShow'])->name('inspections.show');
        Route::get('/inspection-images/{image}', [UserFeatureController::class, 'inspectionImage'])->name('inspection-images.show');
        Route::post('/products/{product}/orders', [UserFeatureController::class, 'orderStore'])->name('orders.store');
        Route::get('/cart', [UserFeatureController::class, 'cart'])->name('cart');
        Route::post('/cart/{product}', [UserFeatureController::class, 'cartStore'])->name('cart.store');
        Route::delete('/cart/{product}', [UserFeatureController::class, 'cartDestroy'])->name('cart.destroy');
        Route::post('/checkout', [UserFeatureController::class, 'cartCheckout'])->name('checkout');
        Route::get('/orders', [UserFeatureController::class, 'orders'])->name('orders');
        Route::get('/orders/{order}', [UserFeatureController::class, 'orderShow'])->name('orders.show');
        Route::delete('/orders/{order}', [UserFeatureController::class, 'orderDestroy'])->name('orders.destroy');
        Route::patch('/orders/{order}/status', [UserFeatureController::class, 'orderStatus'])->name('orders.status');
        Route::get('/wallet', [UserFeatureController::class, 'wallet'])->name('wallet');
        Route::post('/rewards/{reward}/redeem', [UserFeatureController::class, 'rewardRedeem'])->name('rewards.redeem');
        Route::post('/friends', [UserFeatureController::class, 'sendFriend'])->name('friends.store');
        Route::patch('/friends/{friendship}', [UserFeatureController::class, 'friendshipUpdate'])->name('friends.update');
        Route::get('/community/contact/{user}', [UserFeatureController::class, 'startCommunityConversation'])->name('community.contact');
        Route::get('/conversations', [UserFeatureController::class, 'conversations'])->name('conversations');
        Route::get('/conversations/{conversation}', [UserFeatureController::class, 'conversationShow'])->name('conversations.show');
        Route::post('/conversations/{conversation}/messages', [UserFeatureController::class, 'messageStore'])->name('messages.store');
        Route::get('/notifications', [UserFeatureController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/{id}/read', [UserFeatureController::class, 'notificationRead'])->name('notifications.read');
        Route::post('/community/posts', [UserFeatureController::class, 'communityPostStore'])->name('community.posts.store');
        Route::post('/community/posts/{post}/comments', [UserFeatureController::class, 'communityCommentStore'])->name('community.comments.store');
        Route::post('/community/posts/{post}/likes', [UserFeatureController::class, 'communityPostLike'])->name('community.posts.likes');
        Route::post('/community/posts/{post}/reports', [UserFeatureController::class, 'communityPostReport'])->name('community.posts.reports');
        Route::post('/marketplace/product/{product}/comments', [UserFeatureController::class, 'productCommentStore'])->name('products.comments.store');
        Route::post('/marketplace/product/{product}/reports', [UserFeatureController::class, 'productReport'])->name('products.reports');
    });

    /*
    |----------------------------------------------------------------------
    | Admins only
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminFeatureController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminFeatureController::class, 'users'])->name('users');
        Route::patch('/users/{user}/role', [AdminFeatureController::class, 'updateUserRole'])->name('users.role');
        Route::patch('/users/{user}/active', [AdminFeatureController::class, 'updateUserActive'])->name('users.active');
        Route::get('/inspections', [AdminFeatureController::class, 'inspections'])->name('inspections');
        Route::get('/inspections/{submission}', [UserFeatureController::class, 'inspectionShow'])->name('inspections.show');
        Route::get('/inspection-images/{image}', [UserFeatureController::class, 'inspectionImage'])->name('inspection-images.show');
        Route::patch('/inspections/{submission}/review', [AdminFeatureController::class, 'reviewInspection'])->name('inspections.review');
        Route::get('/orders', [AdminFeatureController::class, 'orders'])->name('orders');
        Route::get('/products', [AdminFeatureController::class, 'products'])->name('products');
        Route::patch('/products/{product}/status', [AdminFeatureController::class, 'productStatus'])->name('products.status');
        Route::get('/rewards', [AdminFeatureController::class, 'rewards'])->name('rewards');
        Route::post('/rewards', [AdminFeatureController::class, 'rewardStore'])->name('rewards.store');
        Route::get('/reports', [AdminFeatureController::class, 'reports'])->name('reports');
        Route::get('/community-safety', [AdminFeatureController::class, 'communitySafety'])->name('community.violations');
        Route::put('/commission', [AdminFeatureController::class, 'updateCommission'])->name('commission.update');
        Route::patch('/community-violations/{violation}/ban', [AdminFeatureController::class, 'banViolationUser'])->name('community.violations.ban');
        Route::patch('/reports/{report}', [AdminFeatureController::class, 'reportUpdate'])->name('reports.update');
        Route::resource('/categories', \App\Http\Controllers\CategoryController::class)->except(['show']);
        Route::resource('/hubs', \App\Http\Controllers\CollectionPointController::class)->except(['show']);
    });

    /*
    |----------------------------------------------------------------------
    | Technicians (admins can access too)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:technician,admin')->prefix('technician')->name('technician.')->group(function () {
        Route::get('/dashboard', fn () => view('pages.technician-dashboard'))->name('dashboard');

        // Next: inspections, products
    });
    });
});
