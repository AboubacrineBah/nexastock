<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/connexion', [AuthController::class, 'show'])->name('login');
Route::post('/connexion', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Déclarées avant articles/{article} pour que « create » ne soit pas lu comme un identifiant.
    Route::middleware('can:manage-catalog')->group(function () {
        Route::resource('articles', ProductController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('marques', BrandController::class)->only(['index', 'store']);
        Route::resource('fournisseurs', SupplierController::class)->except('destroy')->parameters(['fournisseurs' => 'fournisseur']);
    });
    Route::resource('articles', ProductController::class)->only(['index', 'show']);

    Route::middleware('can:receive-stock')->group(function () {
        Route::resource('receptions', ReceptionController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::get('/mouvements', [StockMovementController::class, 'index'])->name('mouvements.index');
    Route::get('/mouvements/nouveau', [StockMovementController::class, 'create'])->name('mouvements.create');
    Route::post('/mouvements', [StockMovementController::class, 'store'])->name('mouvements.store');

    Route::middleware('can:view-costs')->group(function () {
        Route::get('/rapports', [DashboardController::class, 'reports'])->name('rapports');
        Route::get('/rapports/stock/pdf', [DashboardController::class, 'stockPdf'])->name('rapports.stock.pdf');
    });
});
