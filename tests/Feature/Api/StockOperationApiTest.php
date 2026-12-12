<?php

namespace Tests\Feature\Api;

use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StockOperationApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_supplies_stock_through_the_api(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $response = $this->postJson('/api/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
            'reason' => 'Réception fournisseur',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'supply');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => 'in',
            'quantity' => 50,
            'stock_after' => 50,
        ]);
    }

    #[Test]
    public function it_sells_stock_through_the_api(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $response = $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 10,
            'reason' => 'Vente client',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'sale');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 40,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => 'out',
            'quantity' => 10,
            'stock_after' => 40,
        ]);
    }

    #[Test]
    public function it_returns_a_json_error_when_stock_is_insufficient(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $response = $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 10,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('code', 'insufficient_stock')
            ->assertJsonPath('details.requested', 10)
            ->assertJsonPath('details.available', 5);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);
    }

    #[Test]
    public function it_returns_a_json_error_when_seller_belongs_to_another_store(): void
    {
        $store = Store::factory()->create();
        $otherStore = Store::factory()->create();
        $article = Article::factory()->create();

        $seller = Seller::factory()->create([
            'store_id' => $otherStore->id,
            'is_active' => true,
        ]);

        Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $response = $this->postJson('/api/stock-operations/sale', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 5,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('code', 'seller_store_mismatch');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);
    }

    #[Test]
    public function it_transfers_stock_between_two_stores(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 50,
        ]);

        $response = $this->postJson('/api/stock-operations/transfer', [
            'from_store_id' => $sourceStore->id,
            'to_store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 15,
            'reason' => 'Rééquilibrage du stock',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'transfer');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 35,
        ]);

        $this->assertDatabaseHas('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 15,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'type' => 'out',
            'quantity' => 15,
            'stock_after' => 35,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'type' => 'in',
            'quantity' => 15,
            'stock_after' => 15,
        ]);
    }

    #[Test]
    public function it_rejects_a_transfer_with_insufficient_stock(): void
    {
        $sourceStore = Store::factory()->create();
        $destinationStore = Store::factory()->create();
        $article = Article::factory()->create();

        Stock::factory()->create([
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $response = $this->postJson('/api/stock-operations/transfer', [
            'from_store_id' => $sourceStore->id,
            'to_store_id' => $destinationStore->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('code', 'insufficient_stock');

        $this->assertDatabaseHas('stocks', [
            'store_id' => $sourceStore->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseMissing('stocks', [
            'store_id' => $destinationStore->id,
            'article_id' => $article->id,
        ]);
    }

    #[Test]
    public function it_lists_stock_movements_for_a_store_and_article(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $this->postJson('/api/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 20,
        ])->assertCreated();

        $response = $this->getJson(
            "/api/stores/{$store->id}/articles/{$article->id}/movements"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'in')
            ->assertJsonPath('data.0.quantity', 20);
    }

    #[Test]
    public function it_lists_stock_operations(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $this->postJson('/api/stock-operations/supply', [
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 20,
        ])->assertCreated();

        $response = $this->getJson('/api/stock-operations');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    #[Test]
    public function it_returns_a_json_404_for_an_unknown_operation(): void
    {
        $response = $this->getJson('/api/stock-operations/00000000-0000-0000-0000-000000000000');

        $response->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    #[Test]
    public function it_returns_json_validation_errors_for_invalid_supply(): void
    {
        $response = $this->postJson('/api/stock-operations/supply', [
            'store_id' => 999999,
            'article_id' => 999999,
            'quantity' => 0,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'store_id',
                'article_id',
                'quantity',
            ]);
    }
}
