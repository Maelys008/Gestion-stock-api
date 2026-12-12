<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStockOperationException;
use App\Exceptions\SellerStoreMismatchException;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Store;
use App\Services\StockOperationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StockOperationServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockOperationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(StockOperationService::class);
    }

    // =====================================================================
    // SUPPLY
    // =====================================================================

    #[Test]
    public function supply_increases_stock_and_creates_in_movement(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $operation = $this->service->supply($store->id, $article->id, 10, 'Réappro');

        // 1. L'opération est créée avec le bon type
        $this->assertSame(StockOperationType::SUPPLY, $operation->type);
        $this->assertNull($operation->seller_id);
        $this->assertSame('Réappro', $operation->reason);
        $this->assertNotNull($operation->id); // UUID généré

        // 2. Un seul mouvement IN
        $this->assertCount(1, $operation->movements);
        $movement = $operation->movements->first();
        $this->assertSame(StockMovementType::IN, $movement->type);
        $this->assertSame(10, $movement->quantity);
        $this->assertSame(10, $movement->stock_after);

        // 3. Le stock est bien incrémenté
        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);
    }

    #[Test]
    public function supply_accumulates_on_existing_stock(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $operation = $this->service->supply($store->id, $article->id, 10);

        $this->assertSame(15, $operation->movements->first()->stock_after);
        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 15,
        ]);
    }

    #[Test]
    public function supply_rejects_zero_quantity(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $this->expectException(InvalidStockOperationException::class);

        $this->service->supply($store->id, $article->id, 0);
    }

    #[Test]
    public function supply_rejects_unknown_store(): void
    {
        $article = Article::factory()->create();

        $this->expectException(InvalidStockOperationException::class);
        $this->expectExceptionMessage("Le magasin indiqué n'existe pas.");

        $this->service->supply(99999, $article->id, 5);
    }

    // =====================================================================
    // SALE
    // =====================================================================

    #[Test]
    public function sale_decreases_stock_and_creates_out_movement(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id]);
        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $operation = $this->service->sale($store->id, $article->id, $seller->id, 5, 'Vente test');

        $this->assertSame(StockOperationType::SALE, $operation->type);
        $this->assertSame($seller->id, $operation->seller_id);

        $this->assertCount(1, $operation->movements);
        $movement = $operation->movements->first();
        $this->assertSame(StockMovementType::OUT, $movement->type);
        $this->assertSame(5, $movement->quantity);
        $this->assertSame(45, $movement->stock_after);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 45,
        ]);
    }

    #[Test]
    public function sale_rejects_insufficient_stock(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id]);
        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 8,
        ]);

        try {
            $this->service->sale($store->id, $article->id, $seller->id, 15);
            $this->fail('Une InsufficientStockException aurait dû être lancée.');
        } catch (InsufficientStockException $e) {
            $this->assertSame(15, $e->requested);
            $this->assertSame(8, $e->available);
        }

        // VÉRIFICATION CRITIQUE : le stock n'a PAS bougé
        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 8,
        ]);

        // Et aucun mouvement n'a été créé
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('stock_operations', 0);
    }

    #[Test]
    public function sale_rejects_seller_from_another_store(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();
        $article = Article::factory()->create();
        $sellerB = Seller::factory()->create(['store_id' => $storeB->id]);
        Stock::factory()->create([
            'store_id' => $storeA->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $this->expectException(SellerStoreMismatchException::class);

        $this->service->sale($storeA->id, $article->id, $sellerB->id, 5);
    }

    #[Test]
    public function sale_rejects_inactive_seller(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $seller = Seller::factory()->create([
            'store_id' => $store->id,
            'is_active' => false,
        ]);
        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $this->expectException(InvalidStockOperationException::class);
        $this->expectExceptionMessage('Ce vendeur est inactif.');

        $this->service->sale($store->id, $article->id, $seller->id, 5);
    }

    // =====================================================================
    // TRANSFER
    // =====================================================================

    #[Test]
    public function transfer_moves_stock_and_creates_two_movements(): void
    {
        $from = Store::factory()->create();
        $to = Store::factory()->create();
        $article = Article::factory()->create();
        Stock::factory()->create([
            'store_id' => $from->id,
            'article_id' => $article->id,
            'quantity' => 30,
        ]);
        Stock::factory()->create([
            'store_id' => $to->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $operation = $this->service->transfer($from->id, $to->id, $article->id, 10);

        $this->assertSame(StockOperationType::TRANSFER, $operation->type);
        $this->assertCount(2, $operation->movements);

        // Sortie du magasin source
        $out = $operation->movements->firstWhere('type', StockMovementType::OUT);
        $this->assertNotNull($out);
        $this->assertSame($from->id, $out->store_id);
        $this->assertSame(10, $out->quantity);
        $this->assertSame(20, $out->stock_after);

        // Entrée dans le magasin destinataire
        $in = $operation->movements->firstWhere('type', StockMovementType::IN);
        $this->assertNotNull($in);
        $this->assertSame($to->id, $in->store_id);
        $this->assertSame(10, $in->quantity);
        $this->assertSame(15, $in->stock_after);

        // Stocks mis à jour
        $this->assertDatabaseHas('stocks', [
            'store_id' => $from->id, 'article_id' => $article->id, 'quantity' => 20,
        ]);
        $this->assertDatabaseHas('stocks', [
            'store_id' => $to->id, 'article_id' => $article->id, 'quantity' => 15,
        ]);
    }

    #[Test]
    public function transfer_rejects_insufficient_source_stock_and_changes_nothing(): void
    {
        $from = Store::factory()->create();
        $to = Store::factory()->create();
        $article = Article::factory()->create();
        Stock::factory()->create([
            'store_id' => $from->id,
            'article_id' => $article->id,
            'quantity' => 3,
        ]);
        Stock::factory()->create([
            'store_id' => $to->id,
            'article_id' => $article->id,
            'quantity' => 100,
        ]);

        try {
            $this->service->transfer($from->id, $to->id, $article->id, 10);
            $this->fail('Une InsufficientStockException aurait dû être lancée.');
        } catch (InsufficientStockException $e) {
            $this->assertSame(10, $e->requested);
            $this->assertSame(3, $e->available);
        }

        // VÉRIFICATION CRITIQUE : aucun des deux stocks n'a bougé
        $this->assertDatabaseHas('stocks', [
            'store_id' => $from->id, 'article_id' => $article->id, 'quantity' => 3,
        ]);
        $this->assertDatabaseHas('stocks', [
            'store_id' => $to->id, 'article_id' => $article->id, 'quantity' => 100,
        ]);

        // Aucune opération ni mouvement créé
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('stock_operations', 0);
    }

    #[Test]
    public function transfer_rejects_same_store(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $this->expectException(InvalidStockOperationException::class);
        $this->expectExceptionMessage('Impossible de transférer vers le même magasin.');

        $this->service->transfer($store->id, $store->id, $article->id, 5);
    }

    #[Test]
    public function transfer_creates_destination_stock_row_if_missing(): void
    {
        $from = Store::factory()->create();
        $to = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $from->id,
            'article_id' => $article->id,
            'quantity' => 20,
        ]);
        // ⚠️ PAS de stock dans $to au départ

        $this->assertDatabaseMissing('stocks', [
            'store_id' => $to->id,
            'article_id' => $article->id,
        ]);

        $this->service->transfer($from->id, $to->id, $article->id, 10);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $to->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);
    }
}
