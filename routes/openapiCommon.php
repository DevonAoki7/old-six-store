<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Shop\CustomerController;

/*
|--------------------------------------------------------------------------
| Openapi Common Routes
|--------------------------------------------------------------------------
| 挂载前缀 openapi，最终路径 /openapi/commons/...
*/

Route::middleware('shopInit')->group(function () {
    Route::prefix('users')->group(function () {
        Route::post('check-email', [CustomerController::class, 'checkEmail']);
    });
});
