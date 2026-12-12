<?php

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStockOperationException;
use App\Exceptions\SellerStoreMismatchException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    // ->withExceptions(function (Exceptions $exceptions): void {
    //     $exceptions->shouldRenderJsonWhen(
    //         fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    //     );
    // })->create();

    ->withExceptions(function (Exceptions $exceptions): void {

        // Toutes les requêtes API doivent recevoir des réponses JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $exception) => $request->is('api/*') || $request->expectsJson()
        );

        // Stock insuffisant.
        $exceptions->render(function (
            InsufficientStockException $exception,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'insufficient_stock',
                'details' => [
                    'requested' => $exception->requested,
                    'available' => $exception->available,
                ],
            ], 422);
        });

        // Vendeur qui n'appartient pas au magasin concerné.
        $exceptions->render(function (
            SellerStoreMismatchException $exception,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'seller_store_mismatch',
            ], 422);
        });

        // Autre règle métier invalide.
        $exceptions->render(function (
            InvalidStockOperationException $exception,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'invalid_stock_operation',
            ], 422);
        });

    })->create();
