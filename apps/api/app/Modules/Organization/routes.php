<?php

declare(strict_types=1);

use App\Modules\Organization\Http\Controllers\AgencyController;
use App\Modules\Organization\Http\Controllers\AuditLogController;
use App\Modules\Organization\Http\Controllers\CompanyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('company', [CompanyController::class, 'show'])->name('company.show');
    Route::patch('company', [CompanyController::class, 'update'])->name('company.update');

    Route::get('agencies', [AgencyController::class, 'index'])->name('agencies.index');
    Route::post('agencies', [AgencyController::class, 'store'])->name('agencies.store');
    Route::get('agencies/{agency}', [AgencyController::class, 'show'])->name('agencies.show');
    Route::patch('agencies/{agency}', [AgencyController::class, 'update'])->name('agencies.update');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
