<?php

use App\Http\Controllers\Api\V1\ZkAdmsController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ZKTeco ADMS (Cloud Push) Endpoints — direct device integration (UA300 Pro & others)
Route::prefix('iclock')->withoutMiddleware([ValidateCsrfToken::class])->group(function () {
    Route::get('cdata', [ZkAdmsController::class, 'handshake']);
    Route::post('cdata', [ZkAdmsController::class, 'receiveData']);
    Route::get('getrequest', [ZkAdmsController::class, 'getRequest']);
});
