<?php

use App\Http\Controllers\CareAdminController;
use App\Http\Controllers\CarePublicController;
use Illuminate\Support\Facades\Route;

// Public Service Portal
Route::get('/', [CarePublicController::class, 'index'])->name('care.public.index');
Route::post('/submit', [CarePublicController::class, 'store'])->name('care.public.store');
Route::get('/track', [CarePublicController::class, 'track'])->name('care.public.track');
Route::post('/track/{ticketNumber}/reply', [CarePublicController::class, 'reply'])->name('care.public.reply');
Route::post('/track/{ticketNumber}/feedback', [CarePublicController::class, 'feedback'])->name('care.public.feedback');

// Admin Auth
Route::get('/admin/login', [CareAdminController::class, 'loginForm'])->name('login');
Route::post('/admin/login', [CareAdminController::class, 'login'])->name('care.admin.login.submit');
Route::post('/admin/logout', [CareAdminController::class, 'logout'])->name('care.admin.logout');

// Central Admin Dashboard
Route::middleware('auth')->prefix('admin')->name('care.admin.')->group(function () {
    Route::get('/', [CareAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/tickets/{ticketNumber}', [CareAdminController::class, 'showTicket'])->name('ticket');
    Route::patch('/tickets/{ticketNumber}', [CareAdminController::class, 'updateTicket'])->name('ticket.update');
    Route::post('/tickets/{ticketNumber}/reply', [CareAdminController::class, 'replyTicket'])->name('ticket.reply');
    Route::post('/tickets/{ticketNumber}/notes', [CareAdminController::class, 'addInternalNote'])->name('ticket.notes');
    Route::post('/profile-contacts', [CareAdminController::class, 'updateProfile'])->name('profile.update');
    Route::get('/notifications/unread', [CareAdminController::class, 'unreadNotifications'])->name('notifications.unread');
    Route::post('/notifications/read', [CareAdminController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::post('/wa-digest/run', [CareAdminController::class, 'triggerWaDigest'])->name('wa-digest.run');
});
