<?php

use App\Http\Controllers\CareAdminController;
use App\Http\Controllers\CarePublicController;
use App\Http\Controllers\CareSsoController;
use App\Http\Controllers\WhatsAppQueueController;
use App\Http\Middleware\EnsureCareStaff;
use Illuminate\Support\Facades\Route;

// Service Portal (Submit khusus akun login Program IHI)
Route::get('/', [CarePublicController::class, 'index'])->name('care.public.index');
Route::middleware('auth')->post('/submit', [CarePublicController::class, 'store'])->name('care.public.store');
Route::get('/track', [CarePublicController::class, 'track'])->name('care.public.track');
Route::post('/track/{ticketNumber}/reply', [CarePublicController::class, 'reply'])->name('care.public.reply');
Route::post('/track/{ticketNumber}/feedback', [CarePublicController::class, 'feedback'])->name('care.public.feedback');

// Authenticated User Ticket Portal (via SSO / Login)
Route::middleware('auth')->get('/my-tickets', [CarePublicController::class, 'myTickets'])->name('care.public.my-tickets');

// SSO Portal Program
Route::get('/sso/login', [CareSsoController::class, 'redirectToPortal'])->name('sso.login');
Route::get('/sso/callback', [CareSsoController::class, 'callback'])->name('sso.callback');

// Admin Auth
Route::get('/admin/login', [CareAdminController::class, 'loginForm'])->name('login');
Route::post('/admin/login', [CareAdminController::class, 'login'])->name('care.admin.login.submit');
Route::post('/admin/logout', [CareAdminController::class, 'logout'])->name('care.admin.logout');

// Central Admin Dashboard
Route::middleware(['auth', EnsureCareStaff::class])->prefix('admin')->name('care.admin.')->group(function () {
    Route::get('/', [CareAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/tickets/{ticketNumber}', [CareAdminController::class, 'showTicket'])->name('ticket');
    Route::patch('/tickets/{ticketNumber}', [CareAdminController::class, 'updateTicket'])->name('ticket.update');
    Route::post('/tickets/{ticketNumber}/quick-resolve', [CareAdminController::class, 'quickResolve'])->name('ticket.quick-resolve');
    Route::post('/tickets/{ticketNumber}/reply', [CareAdminController::class, 'replyTicket'])->name('ticket.reply');
    Route::post('/tickets/{ticketNumber}/notes', [CareAdminController::class, 'addInternalNote'])->name('ticket.notes');
    Route::post('/profile-contacts', [CareAdminController::class, 'updateProfile'])->name('profile.update');
    Route::get('/notifications/unread', [CareAdminController::class, 'unreadNotifications'])->name('notifications.unread');
    Route::post('/notifications/read', [CareAdminController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::post('/wa-digest/run', [CareAdminController::class, 'triggerWaDigest'])->name('wa-digest.run');
    Route::post('/sync-elearning', [CareAdminController::class, 'syncElearning'])->name('sync-elearning');
    Route::post('/test-email', [CareAdminController::class, 'testEmail'])->name('test-email');
    Route::post('/test-whatsapp', [CareAdminController::class, 'testWhatsApp'])->name('test-whatsapp');

    // Isolated WhatsApp Service Queue & Operator Module
    Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/', [WhatsAppQueueController::class, 'index'])->name('index');
        Route::post('/divisions', [WhatsAppQueueController::class, 'storeDivision'])->name('divisions.store');
        Route::delete('/divisions/{division}', [WhatsAppQueueController::class, 'deleteDivision'])->name('divisions.delete');
        Route::post('/subdivisions', [WhatsAppQueueController::class, 'storeSubdivision'])->name('subdivisions.store');
        Route::delete('/subdivisions/{subdivision}', [WhatsAppQueueController::class, 'deleteSubdivision'])->name('subdivisions.delete');
        Route::post('/operators', [WhatsAppQueueController::class, 'storeOperator'])->name('operators.store');
        Route::delete('/operators/{operator}', [WhatsAppQueueController::class, 'deleteOperator'])->name('operators.delete');
        Route::post('/tickets/{ticket}/serve', [WhatsAppQueueController::class, 'serveTicket'])->name('tickets.serve');
        Route::post('/tickets/{ticket}/reply', [WhatsAppQueueController::class, 'replyTicket'])->name('tickets.reply');
        Route::post('/tickets/{ticket}/close', [WhatsAppQueueController::class, 'closeTicket'])->name('tickets.close');
        Route::post('/operational-hours', [WhatsAppQueueController::class, 'updateOperationalHours'])->name('operational-hours.update');
        Route::post('/simulate', [WhatsAppQueueController::class, 'simulateInbound'])->name('simulate');
    });
});
