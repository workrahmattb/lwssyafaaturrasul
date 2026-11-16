<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Livewire\Admin\CampaignDonationManager;
use App\Livewire\Admin\CampaignManager;
use App\Livewire\Admin\UnitUsahaReportManager;
use App\Livewire\DonationFlow;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', DonationFlow::class)->name('donation');

// Campaigns
Route::get('/kampanye', [App\Livewire\CampaignList::class, 'render'])->name('campaigns.index');
Route::get('/kampanye/{slug}', App\Livewire\CampaignDetail::class)->name('campaigns.detail');
Route::get('/kampanye/{slug}/donasi', App\Livewire\CampaignDonate::class)->name('campaigns.donate');

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/
// Admin login routes
Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.post');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

// Admin dashboard
Route::get('/admin/donations', [DashboardController::class, 'dashboard'])->name('admin.donations')->middleware('admin');
Route::get('/admin/manage', [DashboardController::class, 'manage'])->name('admin.manage')->middleware('admin');
Route::get('/admin/campaign-donation', CampaignDonationManager::class)->name('admin.campaign-donation')->middleware('admin');

// Admin campaigns
Route::get('/admin/campaigns', CampaignManager::class)->name('admin.campaigns')->middleware('admin');

// Admin unit usaha reports
Route::get('/admin/unit-usaha', UnitUsahaReportManager::class)->name('admin.unit-usaha')->middleware('admin');

// Export routes
Route::get('/admin/export/penyaluran', [ExportController::class, 'exportDisbursements'])->name('admin.export.penyaluran')->middleware('admin');
Route::get('/admin/export/donations', [ExportController::class, 'exportDonations'])->name('admin.export.donations')->middleware('admin');
Route::get('/admin/export/campaign-donations', [ExportController::class, 'exportCampaignDonations'])->name('admin.export.campaign-donations')->middleware('admin');
Route::get('/admin/export/unit-usaha', [ExportController::class, 'exportUnitUsaha'])->name('admin.export.unit-usaha')->middleware('admin');

Route::get('/admin/penyaluran', \App\Livewire\Admin\DisbursementManager::class)
    ->name('admin.penyaluran')->middleware('admin');

Route::get('/laporan', \App\Livewire\PublicDashboard::class)->name('reports.dashboard');
Route::get('/laporan/data/{section}', \App\Livewire\PublicReportTable::class)
    ->whereIn('section', ['penyaluran', 'unit-usaha', 'donasi-umum'])->name('reports.table');

Route::get('/wakaf/sesi', \App\Http\Controllers\WakafSessionController::class)->middleware('throttle:60,1')->name('wakaf.session');
Route::get('/wakaf/pembayaran/{draft}', DonationFlow::class)->whereUuid('draft')->name('wakaf.payment');
Route::get('/wakaf/ubah/{draft}', DonationFlow::class)->whereUuid('draft')->name('wakaf.edit');
