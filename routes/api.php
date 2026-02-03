<?php

use App\Http\Controllers\ForwarderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// Health check endpoint
Route::get('/health', [ForwarderController::class, 'health'])->name('forwarder.health');

// Forward all requests to target server
// This catches all methods and paths under /forward/*
Route::any('/forward/{path?}', [ForwarderController::class, 'forward'])
    ->where('path', '.*')
    ->name('forwarder.forward');
