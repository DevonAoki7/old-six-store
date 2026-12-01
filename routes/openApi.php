<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Shop\CustomerController;

/*
|--------------------------------------------------------------------------
| Openapi Routes
|--------------------------------------------------------------------------
| 挂载前缀 openapi，最终路径 /openapi
*/

Route::middleware('shopInit')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [CustomerController::class, 'login']);
    });
});
