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
 * Os nomes recebem o prefixo "api.auth." para não colidirem com as rotas web
 * de mesmo nome (login, register, logout), usadas por route() no PHP e no Ziggy.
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
