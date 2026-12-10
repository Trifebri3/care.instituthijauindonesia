<?php

use App\Http\Controllers\Api\CareApiController;
use App\Http\Controllers\WhatsAppQueueController;
use App\Http\Middleware\EnsureCareApiClient;
use Illuminate\Support\Facades\Route;

// Isolated WhatsApp Queue & Operator Webhook (Fonnte)
Route::match(['get', 'post'], '/whatsapp/webhook', [WhatsAppQueueController::class, 'webhook']);

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'service' => 'CARE Gateway']));

    // Omnichannel Inbound Webhooks
    Route::post('/webhooks/whatsapp', [CareApiController::class, 'whatsappWebhook']);

    Route::middleware([EnsureCareApiClient::class])->group(function () {
        Route::get('/services', [CareApiController::class, 'services']);
        Route::get('/dashboard/overview', [CareApiController::class, 'overview']);

        Route::get('/tickets', [CareApiController::class, 'index']);
        Route::post('/tickets', [CareApiController::class, 'store']);
        Route::get('/tickets/{ticketNumber}', [CareApiController::class, 'show']);
        Route::patch('/tickets/{ticketNumber}', [CareApiController::class, 'update']);
        Route::delete('/tickets/{ticketNumber}', [CareApiController::class, 'destroy']);
        Route::post('/tickets/{ticketNumber}/messages', [CareApiController::class, 'addMessage']);
        Route::post('/tickets/{ticketNumber}/assign', [CareApiController::class, 'assign']);
        Route::post('/tickets/{ticketNumber}/attachments', [CareApiController::class, 'uploadAttachment']);
        Route::post('/tickets/{ticketNumber}/resolve', [CareApiController::class, 'resolve']);
        Route::post('/tickets/{ticketNumber}/feedback', [CareApiController::class, 'feedback']);
    });
});
