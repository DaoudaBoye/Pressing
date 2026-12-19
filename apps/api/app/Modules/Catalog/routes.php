<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\ArticleTypeController;
use App\Modules\Catalog\Http\Controllers\PriceListController;
use App\Modules\Catalog\Http\Controllers\ServiceController;
use App\Modules\Catalog\Http\Controllers\ServiceOptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('article-types', [ArticleTypeController::class, 'index'])->name('article-types.index');
    Route::post('article-types', [ArticleTypeController::class, 'store'])->name('article-types.store');
    Route::patch('article-types/{article_type}', [ArticleTypeController::class, 'update'])->name('article-types.update');

    Route::get('services', [ServiceController::class, 'index'])->name('services.index');
    Route::post('services', [ServiceController::class, 'store'])->name('services.store');
    Route::patch('services/{service}', [ServiceController::class, 'update'])->name('services.update');

    Route::get('service-options', [ServiceOptionController::class, 'index'])->name('service-options.index');
    Route::post('service-options', [ServiceOptionController::class, 'store'])->name('service-options.store');
    Route::patch('service-options/{service_option}', [ServiceOptionController::class, 'update'])->name('service-options.update');

    Route::get('price-list', [PriceListController::class, 'index'])->name('price-list.index');
    Route::put('price-list', [PriceListController::class, 'update'])->name('price-list.update');
    Route::get('article-types/{article_type}/price-history', [PriceListController::class, 'history'])->name('article-types.price-history');
    Route::post('catalog/starter', [PriceListController::class, 'starter'])->name('catalog.starter');
});
