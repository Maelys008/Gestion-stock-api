<?php

use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOperationController;
use App\Http\Controllers\StoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Stores
|--------------------------------------------------------------------------
*/

Route::apiResource('stores', StoreController::class);

/*
|--------------------------------------------------------------------------
| Sellers
|--------------------------------------------------------------------------
*/

Route::apiResource('sellers', SellerController::class);
// Authentification
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});
/*
|--------------------------------------------------------------------------
| Articles
|--------------------------------------------------------------------------
*/

Route::apiResource('articles', ArticleController::class);

/*
|--------------------------------------------------------------------------
| Stocks
|--------------------------------------------------------------------------
*/

// Stocks sous le seuil : cette route doit être déclarée avant /stocks.
Route::get('/stocks/low', [StockController::class, 'lowStock'])
    ->name('stocks.low');

Route::get('/stocks', [StockController::class, 'index'])
    ->name('stocks.index');

// Historique des mouvements d'un article dans un magasin.
Route::get(
    '/stores/{store}/articles/{article}/movements',
    [StockController::class, 'movements']
)->name('stocks.movements');

/*
|--------------------------------------------------------------------------
| Stock operations
|--------------------------------------------------------------------------
*/

Route::get('/stock-operations', [StockOperationController::class, 'index'])
    ->name('stock-operations.index');

Route::post('/stock-operations/supply', [StockOperationController::class, 'supply'])
    ->name('stock-operations.supply');

Route::post('/stock-operations/sale', [StockOperationController::class, 'sale'])
    ->name('stock-operations.sale');

Route::post('/stock-operations/transfer', [StockOperationController::class, 'transfer'])
    ->name('stock-operations.transfer');

Route::get('/stock-operations/{stockOperation}', [StockOperationController::class, 'show'])
    ->name('stock-operations.show');
