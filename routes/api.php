<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QrBridgeController;

Route::get('/qr-bridge/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'QR Bridge API Laravel berhasil diakses.',
    ]);
});

Route::get('/qr-bridge/{token}', [QrBridgeController::class, 'show'])
    ->middleware('throttle:30,1');

Route::post('/qr-bridge/{token}/confirm', [QrBridgeController::class, 'confirm'])
    ->middleware('throttle:10,1');
