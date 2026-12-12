<?php

namespace Tests\Feature\Api;

use App\Models\Article;
use App\Models\Seller;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_an_article(): void
    {
        $response = $this->postJson('/api/articles', [
            'sku' => 'ART-100',
            'name' => 'Clavier USB',
            'description' => 'Clavier filaire',
            'price' => 1500,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'ART-100')
            ->assertJsonPath('data.name', 'Clavier USB');

        $this->assertDatabaseHas('articles', [
            'sku' => 'ART-100',
            'name' => 'Clavier USB',
            'price' => 1500,
        ]);
    }

    #[Test]
    public function it_lists_articles(): void
    {
        Article::factory()->count(3)->create();

        $response = $this->getJson('/api/articles');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    #[Test]
    public function it_shows_an_article(): void
    {
        $article = Article::factory()->create();

        $response = $this->getJson("/api/articles/{$article->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $article->id)
            ->assertJsonPath('data.sku', $article->sku);
    }

    #[Test]
    public function it_updates_an_article(): void
    {
        $article = Article::factory()->create();

        $response = $this->putJson("/api/articles/{$article->id}", [
            'sku' => $article->sku,
            'name' => 'Clavier mécanique',
            'description' => 'Nouvelle description',
            'price' => 2500,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Clavier mécanique')
            ->assertJsonPath('data.price', 2500);

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'name' => 'Clavier mécanique',
            'price' => 2500,
        ]);
    }

    #[Test]
    public function it_deletes_an_article_without_stock_dependencies(): void
    {
        $article = Article::factory()->create();

        $response = $this->deleteJson("/api/articles/{$article->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('articles', [
            'id' => $article->id,
        ]);
    }

    #[Test]
    public function it_creates_a_seller_for_a_store(): void
    {
        $store = Store::factory()->create();

        $response = $this->postJson('/api/sellers', [
            'store_id' => $store->id,
            'first_name' => 'Jean',
            'last_name' => 'Koffi',
            'email' => 'jean.api@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.first_name', 'Jean')
            ->assertJsonPath('data.store.id', $store->id);

        $this->assertDatabaseHas('sellers', [
            'email' => 'jean.api@example.com',
            'store_id' => $store->id,
        ]);
    }

    #[Test]
    public function it_lists_sellers(): void
    {
        $store = Store::factory()->create();

        Seller::factory()->count(3)->create([
            'store_id' => $store->id,
        ]);

        $response = $this->getJson('/api/sellers');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    #[Test]
    public function it_updates_a_seller(): void
    {
        $seller = Seller::factory()->create();

        $response = $this->putJson("/api/sellers/{$seller->id}", [
            'store_id' => $seller->store_id,
            'first_name' => 'Marie',
            'last_name' => $seller->last_name,
            'email' => $seller->email,
            'is_active' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.first_name', 'Marie');

        $this->assertDatabaseHas('sellers', [
            'id' => $seller->id,
            'first_name' => 'Marie',
        ]);
    }

    #[Test]
    public function it_returns_404_for_an_unknown_article(): void
    {
        $response = $this->getJson('/api/articles/999999');

        $response->assertNotFound();
    }

    #[Test]
    public function it_returns_json_validation_errors_for_an_invalid_article(): void
    {
        $response = $this->postJson('/api/articles', [
            'sku' => '',
            'name' => '',
            'price' => -100,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'sku',
                'name',
                'price',
            ]);
    }
}
