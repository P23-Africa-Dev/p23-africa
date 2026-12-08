<?php

use App\Http\Controllers\Bridge\BrnActionController;
use App\Http\Controllers\Bridge\ClickActionController;
use App\Http\Controllers\Bridge\ConsultationActionController;
use App\Http\Controllers\Bridge\ContactActionController;
use App\Http\Controllers\Bridge\EbookActionController;
use App\Http\Controllers\Bridge\EventActionController;
use App\Http\Controllers\Bridge\ResourceHubActionController;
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

// Content › Events
Route::post('/events', [EventActionController::class, 'store'])->name('events.store');
Route::post('/events/{id}', [EventActionController::class, 'update'])->whereNumber('id')->name('events.update');
Route::delete('/events/{id}', [EventActionController::class, 'destroy'])->whereNumber('id')->name('events.destroy');
Route::post('/events/{id}/send-reminder', [EventActionController::class, 'sendReminder'])->whereNumber('id')->name('events.send-reminder');
Route::post('/events/{id}/send-feedback', [EventActionController::class, 'sendFeedback'])->whereNumber('id')->name('events.send-feedback');

// Content › Resource Hub
Route::post('/blogs', [ResourceHubActionController::class, 'storeBlog'])->name('blogs.store');
Route::post('/blogs/{id}', [ResourceHubActionController::class, 'updateBlog'])->whereNumber('id')->name('blogs.update');
Route::delete('/blogs/{id}', [ResourceHubActionController::class, 'destroyBlog'])->whereNumber('id')->name('blogs.destroy');
Route::post('/categories', [ResourceHubActionController::class, 'storeCategory'])->name('categories.store');
Route::post('/categories/{id}', [ResourceHubActionController::class, 'updateCategory'])->whereNumber('id')->name('categories.update');
Route::delete('/categories/{id}', [ResourceHubActionController::class, 'destroyCategory'])->whereNumber('id')->name('categories.destroy');

// Content › Ebook downloads
Route::delete('/ebooks/{type}/{id}', [EbookActionController::class, 'destroy'])
    ->whereIn('type', ['playbook', 'sales-book', 'ultimate-funding'])->whereNumber('id')->name('ebooks.destroy');
Route::post('/ebooks/sales-book/{id}/phone', [EbookActionController::class, 'updateSalesBookPhone'])->whereNumber('id')->name('ebooks.sales-book.phone');
Route::post('/ebooks/sales-book/resend-pending', [EbookActionController::class, 'resendFundingPending'])->name('ebooks.sales-book.resend');

// Applications › Consultations
Route::post('/consultations/bulk-delete', [ConsultationActionController::class, 'bulkDestroy'])->name('consultations.bulk-destroy');
Route::post('/consultations/{id}/reply', [ConsultationActionController::class, 'reply'])->whereNumber('id')->name('consultations.reply');
Route::post('/consultations/{id}/payment-instructions', [ConsultationActionController::class, 'sendPaymentInstructions'])->whereNumber('id')->name('consultations.payment-instructions');
Route::post('/consultations/{id}/mark-paid', [ConsultationActionController::class, 'markPaid'])->whereNumber('id')->name('consultations.mark-paid');
Route::post('/consultations/{id}/schedule', [ConsultationActionController::class, 'schedule'])->whereNumber('id')->name('consultations.schedule');
Route::delete('/consultations/{id}', [ConsultationActionController::class, 'destroy'])->whereNumber('id')->name('consultations.destroy');
Route::post('/chat-messages/{messageId}/read', [ConsultationActionController::class, 'markMessageRead'])->whereNumber('messageId')->name('chat-messages.read');

// Applications › Click reports
Route::post('/clicks/backfill-countries', [ClickActionController::class, 'backfillCountries'])->name('clicks.backfill-countries');
