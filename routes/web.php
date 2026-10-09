<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\EmissionFactorController;
use App\Http\Controllers\Admin\EmissionFactorResearchController;
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Company\DocumentController;
use App\Http\Controllers\Company\EmissionImportController;
use App\Http\Controllers\Company\EmissionSourceController;
use App\Http\Controllers\Company\FacilityController;
use App\Http\Controllers\Company\InventoryController;
use App\Http\Controllers\Company\OrganizationController;
use App\Http\Controllers\Company\ReportController as CompanyReportController;
use App\Http\Controllers\Company\TeamController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Verifier\MessageController;
use App\Http\Controllers\Verifier\VerificationController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WelcomeController::class, 'index'])->name('home');
Route::post('/demo-talebi', [LeadController::class, 'store'])->middleware('throttle:5,1')->name('leads.store');

// Herkese açık rapor doğrulama
Route::get('/verify', [PublicController::class, 'verify'])->name('public.verify');
Route::post('/verify/check', [PublicController::class, 'verifyCheck'])->middleware('throttle:30,1')->name('public.verify.check');
Route::get('/verify/{code}', [PublicController::class, 'verifyByCode'])->middleware('throttle:60,1')->name('public.verify.code');
Route::get('/report/verify/{code}', fn (string $code) => redirect()->route('public.verify.code', $code))->name('report.verify');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    // Yönetim
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('companies', AdminCompanyController::class);
        Route::resource('users', AdminUserController::class);

        Route::get('leads', [AdminLeadController::class, 'index'])->name('leads.index');
        Route::patch('leads/{lead}', [AdminLeadController::class, 'update'])->name('leads.update');
        Route::delete('leads/{lead}', [AdminLeadController::class, 'destroy'])->name('leads.destroy');

        Route::get('activity', [AdminActivityController::class, 'index'])->name('activity.index');

        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [AdminReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/download', [AdminReportController::class, 'download'])->name('reports.download');
        Route::get('reports/{report}/download-en', [AdminReportController::class, 'downloadEn'])->name('reports.download-en');
        Route::post('reports/{report}/assign', [AdminReportController::class, 'assignVerifier'])->name('reports.assign');
        Route::delete('reports/{report}', [AdminReportController::class, 'destroy'])->name('reports.destroy');

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('emission-factors', [EmissionFactorController::class, 'index'])->name('emission-factors.index');
        Route::get('emission-factors/create', [EmissionFactorController::class, 'create'])->name('emission-factors.create');
        Route::post('emission-factors', [EmissionFactorController::class, 'store'])->name('emission-factors.store');
        Route::get('emission-factors/auto-update', [EmissionFactorController::class, 'autoUpdate'])->name('emission-factors.auto-update');
        Route::post('emission-factors/auto-update', [EmissionFactorController::class, 'processAutoUpdate'])->name('emission-factors.process-auto-update');
        Route::get('emission-factors/preview', [EmissionFactorController::class, 'preview'])->name('emission-factors.preview');
        Route::post('emission-factors/approve-import', [EmissionFactorController::class, 'approveImport'])->name('emission-factors.approve-import');
        Route::get('emission-factors/research', [EmissionFactorResearchController::class, 'index'])->name('emission-factors.research');
        Route::get('emission-factors/research-results', [EmissionFactorResearchController::class, 'results'])->name('emission-factors.research-results');
        Route::post('emission-factors/research/collect', [EmissionFactorResearchController::class, 'collect'])->name('emission-factors.research.collect');
        Route::post('emission-factors/research/collect-all', [EmissionFactorResearchController::class, 'collectAll'])->name('emission-factors.research.collect-all');
        Route::post('emission-factors/research/save-selected', [EmissionFactorResearchController::class, 'saveSelected'])->name('emission-factors.research.save-selected');
        Route::get('emission-factors/{emissionFactor}/edit', [EmissionFactorController::class, 'edit'])->name('emission-factors.edit');
        Route::put('emission-factors/{emissionFactor}', [EmissionFactorController::class, 'update'])->name('emission-factors.update');
        Route::delete('emission-factors/{emissionFactor}', [EmissionFactorController::class, 'destroy'])->name('emission-factors.destroy');
    });

    // Kurum
    Route::middleware('role:company')->prefix('company')->name('company.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('emissions/import', [EmissionImportController::class, 'create'])->name('emissions.import');
        Route::get('emissions/import/template', [EmissionImportController::class, 'template'])->name('emissions.import.template');
        Route::post('emissions/import', [EmissionImportController::class, 'store'])->middleware('throttle:10,1')->name('emissions.import.store');
        Route::resource('emissions', EmissionSourceController::class)->except('show');

        Route::get('facilities', [FacilityController::class, 'index'])->name('facilities.index');
        Route::post('facilities', [FacilityController::class, 'store'])->name('facilities.store');
        Route::put('facilities/{facility}', [FacilityController::class, 'update'])->name('facilities.update');
        Route::delete('facilities/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');

        Route::get('inventory', [InventoryController::class, 'edit'])->name('inventory.edit');
        Route::put('inventory/{year}', [InventoryController::class, 'update'])->whereNumber('year')->name('inventory.update');
        Route::get('api/emission-factors/subcategories/{category}', [EmissionSourceController::class, 'getSubcategories'])->name('api.emission-factors.subcategories');
        Route::get('api/emission-factors/details', [EmissionSourceController::class, 'getFactorDetails'])->name('api.emission-factors.details');

        Route::post('emissions/{emission}/documents', [DocumentController::class, 'upload'])->name('emissions.documents.upload');
        Route::delete('emissions/{emission}/documents/{documentIndex}', [DocumentController::class, 'delete'])->name('emissions.documents.delete');

        Route::get('reports', [CompanyReportController::class, 'index'])->name('reports.index');
        Route::get('reports/create', [CompanyReportController::class, 'create'])->name('reports.create');
        Route::post('reports', [CompanyReportController::class, 'store'])->name('reports.store');
        Route::get('reports/{report}', [CompanyReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/download', [CompanyReportController::class, 'download'])->name('reports.download');
        Route::get('reports/{report}/download-en', [CompanyReportController::class, 'downloadEn'])->name('reports.download-en');

        Route::get('organization', [OrganizationController::class, 'edit'])->name('organization.edit');
        Route::put('organization', [OrganizationController::class, 'update'])->name('organization.update');

        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::post('team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('team/{user}', [TeamController::class, 'toggle'])->name('team.toggle');
    });

    // Doğrulayıcı
    Route::middleware('role:verifier')->prefix('verifier')->name('verifier.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('verifications', [VerificationController::class, 'index'])->name('verifications.index');
        Route::get('verifications/{verification}', [VerificationController::class, 'show'])->name('verifications.show');
        Route::get('verifications/{verification}/edit', [VerificationController::class, 'edit'])->name('verifications.edit');
        Route::put('verifications/{verification}', [VerificationController::class, 'update'])->name('verifications.update');
        Route::get('reports/{report}/download', [VerificationController::class, 'download'])->name('reports.download');
        Route::get('reports/{report}/download-en', [VerificationController::class, 'downloadEn'])->name('reports.download-en');
        Route::post('verifications/{verification}/document-request', [MessageController::class, 'requestDocument'])->name('verifications.document-request');
    });

    // Belge görüntüleme - kurum ve doğrulayıcı ortak (yetki kontrolü controller içinde)
    Route::get('company/emissions/{emission}/documents/{documentIndex}', [DocumentController::class, 'show'])->name('company.emissions.documents.show');
    Route::get('company/emissions/{emission}/documents/{documentIndex}/download', [DocumentController::class, 'download'])->name('company.emissions.documents.download');
});

require __DIR__.'/auth.php';
