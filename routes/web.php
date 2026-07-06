<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MerchantProfileController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PunchoutSessionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketing site
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('services', [PageController::class, 'services'])->name('services');
Route::get('contact', [ContactController::class, 'show'])->name('contact');
Route::post('contact', [ContactController::class, 'store'])->name('contact.store');

/*
|--------------------------------------------------------------------------
| Merchant dashboard (web, session auth)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('profile', [MerchantProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [MerchantProfileController::class, 'update'])->name('profile.update');
    Route::post('profile/api-key', [MerchantProfileController::class, 'regenerateApiKey'])->name('profile.api-key');

    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Brokered punch-out flow (optional)
|--------------------------------------------------------------------------
| The procurement system's login request and the storefront's checkout both
| live here. They are public endpoints — the merchant is identified by their
| public id, the buyer by an unguessable session token — so they're excluded
| from CSRF in bootstrap/app.php.
*/

Route::match(['get', 'post'], 'punchout/{merchant:public_id}/login/{protocol}', [PunchoutSessionController::class, 'login'])
    ->whereIn('protocol', ['oci', 'peppol', 'cxml'])
    ->name('punchout.login');

Route::post('punchout/checkout/{token}', [PunchoutSessionController::class, 'checkout'])
    ->name('punchout.checkout');
