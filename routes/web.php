<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContestPlayController;
use App\Http\Controllers\Admin\PrizeController;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Contest;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    $contests = Contest::orderByDesc('start_at')->get();

    return view('welcome', compact('contests'));
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/contests/{contest}', [ContestPlayController::class, 'show'])
        ->middleware('role:admin,vip,signed-in')
        ->name('contests.show');
    Route::post('/contests/{contest}', [ContestPlayController::class, 'submit'])
        ->middleware('role:admin,vip,signed-in')
        ->name('contests.submit');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/prizes', [PrizeController::class, 'index'])->name('admin.prizes.index');
        Route::post('/admin/prizes', [PrizeController::class, 'store'])->name('admin.prizes.store');
        Route::get('/admin/contests/{contest}/participants', [PrizeController::class, 'participants'])
            ->name('admin.contests.participants');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
