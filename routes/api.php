<?php

use App\Http\Controllers\API\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded in bootstrap/app.php within a group which is assigned
| the "api" middleware group (prefix /api). Enjoy building your API!
|
*/

/*
 * Authentication Routes
 *
 * The names get the "api.auth." prefix so that they do not clash with the web routes
 * of the same name (login, register, logout), used by route() in PHP and in Ziggy.
 * */
Route::group(['prefix' => 'auth', 'as' => 'api.auth.'], function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->name('register');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login');

    Route::group(['middleware' => 'auth:sanctum'], function () {
        Route::get('/user', [AuthController::class, 'user'])
            ->name('user');

        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('logout');

        Route::post('/logout-all-devices', [AuthController::class, 'logoutAllDevices'])
            ->name('logoutAllDevices');
    });
});
