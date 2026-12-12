<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStockOperationException;
use App\Exceptions\SellerStoreMismatchException;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

class StockOperationService
{
    /**
     * Approvisionner le stock d'un magasin.
     */
    public function supply(
        int $storeId,
        int $articleId,
        int $quantity,
        ?string $reason = null
    ): StockOperation {
        return DB::transaction(function () use (
            $storeId,
            $articleId,
            $quantity,
            $reason
        ) {
            $this->validateQuantity($quantity);
            $this->validateStoreAndArticle($storeId, $articleId);

            // Garantir l'existence de la ligne de stock.
            $this->ensureStockRowExists($storeId, $articleId);

            // Incrémenter le stock.
            DB::table('stocks')
                ->where('store_id', $storeId)
                ->where('article_id', $articleId)
                ->increment('quantity', $quantity);

            $stockAfter = $this->getStockQuantity($storeId, $articleId);

            // Créer l'opération.
            $operation = StockOperation::create([
                'type' => StockOperationType::SUPPLY,
                'seller_id' => null,
                'reason' => $reason,
            ]);

            // Enregistrer le mouvement d'entrée.
            $this->createMovement(
                $operation,
                $storeId,
                $articleId,
                StockMovementType::IN,
                $quantity,
                $stockAfter
            );

            return $operation->load('movements');
        }, 3);
    }

    /**
     * Vendre une quantité d'un article dans un magasin.
     */
    public function sale(
        int $storeId,
        int $articleId,
        int $sellerId,
        int $quantity,
        ?string $reason = null
    ): StockOperation {
        return DB::transaction(function () use (
            $storeId,
            $articleId,
            $sellerId,
            $quantity,
            $reason
        ) {
            $this->validateQuantity($quantity);
            $this->validateStoreAndArticle($storeId, $articleId);

            // Vérifier le vendeur.
            $seller = Seller::find($sellerId);

            if (! $seller) {
                throw new InvalidStockOperationException(
                    "Le vendeur indiqué n'existe pas."
                );
            }

            if (! $seller->is_active) {
                throw new InvalidStockOperationException(
                    'Ce vendeur est inactif.'
                );
            }

            if ((int) $seller->store_id !== $storeId) {
                throw new SellerStoreMismatchException;
            }

            // Décrémentation conditionnelle :
            // le stock doit être supérieur ou égal à la quantité demandée.
            $affected = DB::table('stocks')
                ->where('store_id', $storeId)
                ->where('article_id', $articleId)
                ->where('quantity', '>=', $quantity)
                ->decrement('quantity', $quantity);

            if ($affected === 0) {
                $available = $this->getStockQuantity(
                    $storeId,
                    $articleId
                );

                throw new InsufficientStockException(
                    $quantity,
                    $available
                );
            }

            $stockAfter = $this->getStockQuantity($storeId, $articleId);

            // Créer l'opération de vente.
            $operation = StockOperation::create([
                'type' => StockOperationType::SALE,
                'seller_id' => $sellerId,
                'reason' => $reason,
            ]);

            // Enregistrer le mouvement de sortie.
            $this->createMovement(
                $operation,
                $storeId,
                $articleId,
                StockMovementType::OUT,
                $quantity,
                $stockAfter
            );

            return $operation->load('movements');
        }, 3);
    }

    /**
     * Transférer un article d'un magasin vers un autre.
     */
    public function transfer(
        int $fromStoreId,
        int $toStoreId,
        int $articleId,
        int $quantity,
        ?string $reason = null
    ): StockOperation {
        return DB::transaction(function () use (
            $fromStoreId,
            $toStoreId,
            $articleId,
            $quantity,
            $reason
        ) {
            $this->validateQuantity($quantity);

            if ($fromStoreId === $toStoreId) {
                throw new InvalidStockOperationException(
                    'Impossible de transférer vers le même magasin.'
                );
            }

            $this->validateStoreAndArticle($fromStoreId, $articleId);
            $this->validateStoreAndArticle($toStoreId, $articleId);

            // Garantir l'existence du stock destinataire.
            $this->ensureStockRowExists($toStoreId, $articleId);

            // Décrémentation conditionnelle du stock source.
            $affected = DB::table('stocks')
                ->where('store_id', $fromStoreId)
                ->where('article_id', $articleId)
                ->where('quantity', '>=', $quantity)
                ->decrement('quantity', $quantity);

            if ($affected === 0) {
                $available = $this->getStockQuantity(
                    $fromStoreId,
                    $articleId
                );

                throw new InsufficientStockException(
                    $quantity,
                    $available
                );
            }

            // Incrémenter le stock destinataire.
            DB::table('stocks')
                ->where('store_id', $toStoreId)
                ->where('article_id', $articleId)
                ->increment('quantity', $quantity);

            $sourceStockAfter = $this->getStockQuantity(
                $fromStoreId,
                $articleId
            );

            $destinationStockAfter = $this->getStockQuantity(
                $toStoreId,
                $articleId
            );

            // Créer l'opération de transfert.
            $operation = StockOperation::create([
                'type' => StockOperationType::TRANSFER,
                'seller_id' => null,
                'reason' => $reason,
            ]);

            // Mouvement de sortie du magasin source.
            $this->createMovement(
                $operation,
                $fromStoreId,
                $articleId,
                StockMovementType::OUT,
                $quantity,
                $sourceStockAfter
            );

            // Mouvement d'entrée dans le magasin destinataire.
            $this->createMovement(
                $operation,
                $toStoreId,
                $articleId,
                StockMovementType::IN,
                $quantity,
                $destinationStockAfter
            );

            return $operation->load('movements');
        }, 3);
    }

    /**
     * Vérifier que la quantité demandée est strictement positive.
     */
    private function validateQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidStockOperationException(
                'La quantité doit être strictement supérieure à zéro.'
            );
        }
    }

    /**
     * Vérifier l'existence du magasin et de l'article.
     */
    private function validateStoreAndArticle(
        int $storeId,
        int $articleId
    ): void {
        if (! Store::whereKey($storeId)->exists()) {
            throw new InvalidStockOperationException(
                "Le magasin indiqué n'existe pas."
            );
        }

        if (! Article::whereKey($articleId)->exists()) {
            throw new InvalidStockOperationException(
                "L'article indiqué n'existe pas."
            );
        }
    }

    /**
     * Créer la ligne de stock si elle n'existe pas encore.
     *
     * insertOrIgnore permet de respecter la contrainte unique
     * (store_id, article_id) en cas de création concurrente.
     */
    private function ensureStockRowExists(
        int $storeId,
        int $articleId
    ): void {
        DB::table('stocks')->insertOrIgnore([
            'store_id' => $storeId,
            'article_id' => $articleId,
            'quantity' => 0,
            'low_stock_threshold' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Récupérer la quantité actuelle d'un article dans un magasin.
     */
    private function getStockQuantity(
        int $storeId,
        int $articleId
    ): int {
        return (int) (
            DB::table('stocks')
                ->where('store_id', $storeId)
                ->where('article_id', $articleId)
                ->value('quantity') ?? 0
        );
    }

    /**
     * Enregistrer un mouvement de stock.
     */
    private function createMovement(
        StockOperation $operation,
        int $storeId,
        int $articleId,
        StockMovementType $type,
        int $quantity,
        int $stockAfter
    ): StockMovement {
        return StockMovement::create([
            'operation_id' => $operation->id,
            'store_id' => $storeId,
            'article_id' => $articleId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $stockAfter,
        ]);
    }
}
