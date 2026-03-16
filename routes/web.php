<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PinController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Account
    Route::get('/dashboard/balance', [AccountController::class, 'balance'])->name('account.balance');

    // View routes (GET - tanpa rate limit)
    Route::get('/topup', fn() => view('topup'))->name('topup.form');
    Route::get('/transfer', fn() => view('transfer'))->name('transfer.form');
    Route::get('/withdraw', fn() => view('withdraw'))->name('withdraw.form');
    Route::get('/history', [TransactionController::class, 'history'])->name('history');

    Route::get('/pin', [PinController::class, 'index'])->name('pin.index');
    Route::post('/pin', [PinController::class, 'store'])->name('pin.store');
    Route::put('/pin', [PinController::class, 'update'])->name('pin.update');

    // Top-up & Withdraw — max 10x per menit
    Route::middleware('throttle:transactions')->group(function () {
        Route::post('/topup', [TransactionController::class, 'topUp'])->name('topup');
        Route::post('/withdraw', [TransactionController::class, 'withdraw'])->name('withdraw');
    });

    // Transfer — lebih ketat, max 5x per menit
    Route::middleware('throttle:transfer')->group(function () {
        Route::post('/transfer', [TransactionController::class, 'transfer'])->name('transfer');
    });


});

/*
|--------------------------------------------------------------------------
| Temporary / Dev Routes - HAPUS SAAT PRODUCTION
|--------------------------------------------------------------------------
*/

// Debug DB
Route::get('/debug-db', function () {
    return [
        'accounts'     => \App\Models\BankAccount::with('user')->get(),
        'transactions' => \App\Models\Transaction::latest()->get(),
    ];
});

// Deposit manual sementara (tidak ada auth & CSRF protection!)
Route::post('/deposit', [AccountController::class, 'deposit']);

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}', [AdminController::class, 'userDetail'])->name('user.detail');
    Route::get('/activity-logs', [AdminController::class, 'activityLogs'])->name('activity.logs');
    Route::post('/accounts/{account}/freeze', [AdminController::class, 'freezeAccount'])->name('account.freeze');
    Route::post('/accounts/{account}/unfreeze', [AdminController::class, 'unfreezeAccount'])->name('account.unfreeze');
});

Route::get('/preview-email', function () {
    $trx  = App\Models\Transaction::latest()->first();
    $user = $trx->bankAccount->user;
    return new App\Mail\TransactionNotificationMail($trx, $user);
});
Route::get('/test-email', function () {
    $trx  = App\Models\Transaction::latest()->first();
    $user = $trx->bankAccount->user;

    Illuminate\Support\Facades\Mail::to($user->email)
        ->send(new App\Mail\TransactionNotificationMail($trx, $user));

    return 'Email terkirim ke: ' . $user->email;
});

require __DIR__.'/auth.php';