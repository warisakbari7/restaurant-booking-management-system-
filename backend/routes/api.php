<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Manager\ReservationController as ManagerReservationController;

Route::get('/user', function (Request $request) {
    $user =  $request->user();
    return response()->json($user);
})->middleware('auth:sanctum');



Route::middleware('auth:sanctum')->prefix('reservations')->group(function(){
    Route::get('/', [ReservationController::class, 'index']);
    Route::get('/{reservationId}', [ReservationController::class, 'show']);
    Route::patch('/{reservationId}/cancel', [ReservationController::class, 'cancel']);
    Route::patch('/{reservationId}', [ReservationController::class, 'update']);
    Route::post('/', [ReservationController::class, 'store']);

});

Route::middleware(['auth:sanctum', 'role:Manager,Admin'])->prefix('manager')->group(function(){
    Route::patch('/reservations/{reservationId}/status', [ManagerReservationController::class, 'updateStatus']);    
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');