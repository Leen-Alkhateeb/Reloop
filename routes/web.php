<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');

// Placeholder pages so the navbar links do not 404.
// Replace each one with a real controller as the page gets built.
Route::get('/inspect', fn () => view('coming-soon', ['title' => 'AI Studio']))->name('inspect');
Route::get('/marketplace', fn () => view('coming-soon', ['title' => 'Marketplace']))->name('marketplace');
Route::get('/rewards', fn () => view('coming-soon', ['title' => 'Eco Wallet']))->name('rewards');
Route::get('/locations', fn () => view('coming-soon', ['title' => 'Drop-Off Hubs']))->name('locations');
Route::get('/about', fn () => view('coming-soon', ['title' => 'About & Impact']))->name('about');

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
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {

    Route::post('/logout', LogoutController::class)->name('logout');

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
        Route::get('/dashboard', fn () => 'User dashboard')->name('dashboard');

        // Next: submissions (upload device), orders, wallet, profile
    });

    /*
    |----------------------------------------------------------------------
    | Admins only
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', fn () => 'Admin dashboard')->name('dashboard');

        // Next: review submissions, messages, categories, hubs, users
    });

    /*
    |----------------------------------------------------------------------
    | Technicians (admins can access too)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:technician,admin')->prefix('technician')->name('technician.')->group(function () {
        Route::get('/dashboard', fn () => 'Technician dashboard')->name('dashboard');

        // Next: inspections, products
    });
});