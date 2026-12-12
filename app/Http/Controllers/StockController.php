<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stock\IndexStockRequest;
use App\Http\Resources\StockMovementResource;
use App\Http\Resources\StockResource;
use App\Models\Article;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockController extends Controller
{
    /**
     * Consulter les stocks avec filtres et pagination.
     */
    public function index(
        IndexStockRequest $request
    ): AnonymousResourceCollection {
        $filters = $request->validated();

        $query = Stock::query()
            ->with(['store', 'article']);

        if (isset($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (isset($filters['article_id'])) {
            $query->where('article_id', $filters['article_id']);
        }

        if (isset($filters['low_stock']) && $filters['low_stock']) {
            $query->whereColumn(
                'quantity',
                '<=',
                'low_stock_threshold'
            );
        }

        $stocks = $query->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return StockResource::collection($stocks);
    }

    /**
     * Consulter les stocks faibles.
     */
    public function lowStock(
        IndexStockRequest $request
    ): AnonymousResourceCollection {
        $filters = $request->validated();

        $query = Stock::query()
            ->with(['store', 'article'])
            ->whereColumn(
                'quantity',
                '<=',
                'low_stock_threshold'
            );

        if (isset($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (isset($filters['article_id'])) {
            $query->where('article_id', $filters['article_id']);
        }

        $stocks = $query->orderBy('quantity')
            ->paginate($filters['per_page'] ?? 15);

        return StockResource::collection($stocks);
    }

    /**
     * Consulter l'historique des mouvements d'un article
     * dans un magasin précis.
     */
    public function movements(
        Store $store,
        Article $article
    ): AnonymousResourceCollection {
        $movements = StockMovement::query()
            ->with(['store', 'article', 'operation'])
            ->where('store_id', $store->id)
            ->where('article_id', $article->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return StockMovementResource::collection($movements);
    }
}
