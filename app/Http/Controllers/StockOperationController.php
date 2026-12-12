<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockOperation\IndexStockOperationRequest;
use App\Http\Requests\StockOperation\SaleRequest;
use App\Http\Requests\StockOperation\SupplyRequest;
use App\Http\Requests\StockOperation\TransferRequest;
use App\Http\Resources\StockOperationResource;
use App\Models\StockOperation;
use App\Services\StockOperationService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockOperationController extends Controller
{
    public function __construct(
        private readonly StockOperationService $stockOperationService
    ) {
    }

    /**
     * Consulter l'historique général des opérations.
     */
    public function index(
        IndexStockOperationRequest $request
    ): AnonymousResourceCollection {
        $filters = $request->validated();

        $query = StockOperation::query()
            ->with(['seller', 'movements.store', 'movements.article']);

        if (isset($filters['seller_id'])) {
            $query->where('seller_id', $filters['seller_id']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['store_id'])) {
            $query->whereHas('movements', function ($movementQuery) use ($filters) {
                $movementQuery->where('store_id', $filters['store_id']);
            });
        }

        if (isset($filters['article_id'])) {
            $query->whereHas('movements', function ($movementQuery) use ($filters) {
                $movementQuery->where('article_id', $filters['article_id']);
            });
        }

        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $operations = $query
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 15);

        return StockOperationResource::collection($operations);
    }

    /**
     * Effectuer un approvisionnement.
     */
    public function supply(SupplyRequest $request): StockOperationResource
    {
        $data = $request->validated();

        $operation = $this->stockOperationService->supply(
            (int) $data['store_id'],
            (int) $data['article_id'],
            (int) $data['quantity'],
            $data['reason'] ?? null
        );

        return new StockOperationResource($operation);
    }

    /**
     * Effectuer une vente.
     */
    public function sale(SaleRequest $request): StockOperationResource
    {
        $data = $request->validated();

        $operation = $this->stockOperationService->sale(
            (int) $data['store_id'],
            (int) $data['article_id'],
            (int) $data['seller_id'],
            (int) $data['quantity'],
            $data['reason'] ?? null
        );

        return new StockOperationResource($operation);
    }

    /**
     * Effectuer un transfert entre deux magasins.
     */
    public function transfer(
        TransferRequest $request
    ): StockOperationResource {
        $data = $request->validated();

        $operation = $this->stockOperationService->transfer(
            (int) $data['from_store_id'],
            (int) $data['to_store_id'],
            (int) $data['article_id'],
            (int) $data['quantity'],
            $data['reason'] ?? null
        );

        return new StockOperationResource($operation);
    }

    /**
     * Consulter une opération précise.
     */
    public function show(StockOperation $stockOperation): StockOperationResource
    {
        $stockOperation->load([
            'seller',
            'movements.store',
            'movements.article',
        ]);

        return new StockOperationResource($stockOperation);
    }
}
