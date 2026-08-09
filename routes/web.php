<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Android app FCM token registration
Route::post('/fcm.php', [App\Http\Controllers\FcmController::class, 'registerToken']);

Route::get('/tphl-app-delete-process', function () {
    return view('tphl-app-delete-process');
});

// Fallback route for serving storage files if symlink is missing or broken
Route::get('/storage/{path}', function ($path) {
    $fullPath = storage_path('app/public/' . $path);
    if (!file_exists($fullPath)) {
        abort(404);
    }
    return response()->file($fullPath);
})->where('path', '.*');
