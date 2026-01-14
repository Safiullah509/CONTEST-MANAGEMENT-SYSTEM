<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\ContestController;
use App\Http\Controllers\Api\ContestParticipationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

////// auth ////////
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', fn (Request $r) => $r->user());

    Route::post('/contests/{contest}/participate', [ContestParticipationController::class, 'start'])
        ->middleware('throttle:contest-start');
    Route::post('/contests/{contest}/submit', [ContestParticipationController::class, 'submit'])
        ->middleware('throttle:contest-submit');
    Route::get('/contests/{contest}/leaderboard', [ContestParticipationController::class, 'leaderboard']);
    Route::get('/me/contests', [ContestParticipationController::class, 'myContests']);
    Route::get('/me/prizes', [ContestParticipationController::class, 'myPrizes']);
});


////// contests ////////

Route::get('/contests', [ContestController::class, 'index']);
Route::get('/contests/{contest}', [ContestController::class, 'show']);

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/contests', [ContestController::class, 'store']);
});
