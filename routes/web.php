<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\Management;
use App\Http\Controllers\Marketing;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/property/{id}', [PropertyController::class, 'show'])->whereNumber('id')->name('property.show');
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:10,1')->name('leads.store');

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware('api.role:admin')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/leads', [Admin\LeadsController::class, 'index'])->name('leads');
    Route::post('/leads', [Admin\LeadsController::class, 'store'])->name('leads.store');
    Route::post('/leads/{id}/assign', [Admin\LeadsController::class, 'assign'])->name('leads.assign');
    Route::post('/leads/{id}/validate', [Admin\LeadsController::class, 'validateLead'])->name('leads.validate');
    Route::post('/leads/{id}/reject', [Admin\LeadsController::class, 'reject'])->name('leads.reject');
    Route::get('/leads/{id}/bukti-transfer', [Admin\LeadsController::class, 'buktiTransfer'])->name('leads.bukti-transfer');

    Route::get('/kavling', [Admin\KavlingController::class, 'index'])->name('kavling');
    Route::post('/kavling', [Admin\KavlingController::class, 'store'])->name('kavling.store');
    Route::put('/kavling/{id}', [Admin\KavlingController::class, 'update'])->name('kavling.update');
    Route::post('/blok', [Admin\KavlingController::class, 'storeBlok'])->name('blok.store');
    Route::delete('/blok/{id}', [Admin\KavlingController::class, 'destroyBlok'])->name('blok.destroy');

    Route::get('/perumahan', [Admin\PerumahanController::class, 'index'])->name('perumahan');
    Route::post('/perumahan', [Admin\PerumahanController::class, 'store'])->name('perumahan.store');
    Route::put('/perumahan/{id}', [Admin\PerumahanController::class, 'update'])->name('perumahan.update');
    Route::delete('/perumahan/{id}', [Admin\PerumahanController::class, 'destroy'])->name('perumahan.destroy');
    Route::post('/perumahan/{id}/tipe', [Admin\TipeRumahController::class, 'store'])->name('tipe.store');
    Route::put('/tipe/{id}', [Admin\TipeRumahController::class, 'update'])->name('tipe.update');
    Route::delete('/tipe/{id}', [Admin\TipeRumahController::class, 'destroy'])->name('tipe.destroy');

    Route::get('/marketing', [Admin\MarketingController::class, 'index'])->name('marketing');
    Route::post('/marketing', [Admin\MarketingController::class, 'store'])->name('marketing.store');

    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');
});

Route::prefix('marketing')->name('marketing.')->middleware('api.role:marketing')->group(function () {
    Route::get('/', Marketing\DashboardController::class)->name('dashboard');
    Route::get('/leads', [Marketing\LeadController::class, 'index'])->name('leads');
    Route::patch('/leads/{id}', [Marketing\LeadController::class, 'update'])->name('leads.update');
    Route::patch('/leads/{id}/status', [Marketing\LeadController::class, 'updateStatus'])->name('leads.status');
    Route::put('/leads/{id}/timeline', [Marketing\LeadController::class, 'updateTimeline'])->name('leads.timeline');
    Route::post('/leads/{id}/bukti-transfer', [Marketing\LeadController::class, 'uploadBuktiTransfer'])->name('leads.bukti-transfer.upload');
    Route::get('/calendar', [Marketing\CalendarController::class, 'index'])->name('calendar');
    Route::post('/calendar', [Marketing\CalendarController::class, 'store'])->name('calendar.store');
    Route::get('/reports', [Marketing\ReportController::class, 'index'])->name('reports');
    Route::post('/reports', [Marketing\ReportController::class, 'store'])->name('reports.store');
});

// Management (pimpinan) only reads: every route here is a GET.
Route::prefix('management')->name('management.')->middleware('api.role:management')->group(function () {
    Route::get('/', Management\DashboardController::class)->name('dashboard');
    Route::get('/leads', [Management\MonitoringController::class, 'leads'])->name('leads');
    Route::get('/leads/{id}/bukti-transfer', [Management\MonitoringController::class, 'buktiTransfer'])->name('leads.bukti-transfer');
    Route::get('/units', [Management\MonitoringController::class, 'units'])->name('units');
    Route::get('/agenda', [Management\MonitoringController::class, 'agenda'])->name('agenda');
    Route::get('/reports', [Management\MonitoringController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [Management\MonitoringController::class, 'exportReports'])->name('reports.export');
});

Route::prefix('portal')->name('portal.')->middleware('api.role:leads')->group(function () {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/reminders', [PortalController::class, 'timeline'])->name('reminders');
    Route::get('/support', [PortalController::class, 'support'])->name('support');
});
