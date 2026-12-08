<?php

use App\Http\Controllers\Bridge\SyncController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Marketing Engine bridge — /api/bridge/v1/*
|--------------------------------------------------------------------------
| Every request must be HMAC-signed with BRIDGE_SECRET
| (see App\Http\Middleware\VerifyBridgeRequest).
*/

Route::get('/ping', [SyncController::class, 'ping'])->name('ping');

// Full import, ordered by id.
Route::get('/records/{resource}', [SyncController::class, 'records'])->name('records');

// Incremental changes since a watermark (updated_at), plus deletions.
Route::get('/changes/{resource}', [SyncController::class, 'changes'])->name('changes');

// All current ids — lets the engine drop records deleted without events.
Route::get('/ids/{resource}', [SyncController::class, 'ids'])->name('ids');
