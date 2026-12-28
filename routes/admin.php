<?php

// Loaded with prefix('admin'), name prefix 'admin.', and middleware ['web','auth','active','role:admin'].
// Relative URIs and unprefixed names ONLY in this file.

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdministratorController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::get('/notifications/preferences', [NotificationController::class, 'preferences'])->name('notifications.preferences');
Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('throttle:5,1')->name('announcements.store');

Route::resource('customers', CustomerController::class);
Route::resource('contact-messages', ContactMessageController::class)->only(['index', 'show', 'update', 'destroy']);
Route::resource('newsletter-subscribers', NewsletterSubscriberController::class)->only(['index', 'update', 'destroy']);

Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

Route::middleware('role:super_admin')->group(function (): void {
    Route::resource('administrators', AdministratorController::class)->except('show');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});
