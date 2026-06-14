<?php


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\RelayController;


Route::get('/get-status', [RelayController::class, 'getStatus']);
Route::post('/update-status', [RelayController::class, 'updateStatus']);


Route::post('/send-data', [SensorController::class, 'store']);

Route::get('/sensor-latest', [SensorController::class, 'latest']);
Route::get('/sensor-chart', [SensorController::class, 'chart']);
Route::get('/sensor-all', [SensorController::class, 'all']);


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
