<?php

use App\Http\Controllers\Bridge\BrnActionController;
use App\Http\Controllers\Bridge\ContactActionController;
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

/*
| Actions — run the old site's own logic (emails, activity log, observers).
| Responses return the fresh record so the engine can update its mirror.
*/

// Content › Contact submissions
Route::delete('/contacts/{id}', [ContactActionController::class, 'destroy'])->whereNumber('id')->name('contacts.destroy');
Route::post('/contacts/bulk-delete', [ContactActionController::class, 'bulkDestroy'])->name('contacts.bulk-destroy');

// Applications › BRN
Route::post('/brn/{id}/approve', [BrnActionController::class, 'approve'])->whereNumber('id')->name('brn.approve');
Route::post('/brn/{id}/decline', [BrnActionController::class, 'decline'])->whereNumber('id')->name('brn.decline');
Route::delete('/brn/{id}', [BrnActionController::class, 'destroy'])->whereNumber('id')->name('brn.destroy');
