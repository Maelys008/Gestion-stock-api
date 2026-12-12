<?php

namespace Tests\Feature\Api;

use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StoreApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_a_store(): void
    {
        $response = $this->postJson('/api/stores', [
            'code' => 'MAG-001',
            'name' => 'Magasin Centre',
            'address' => 'Cotonou',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.code', 'MAG-001')
            ->assertJsonPath('data.name', 'Magasin Centre');

        $this->assertDatabaseHas('stores', [
            'code' => 'MAG-001',
            'name' => 'Magasin Centre',
        ]);
    }

    #[Test]
    public function it_lists_stores(): void
    {
        Store::factory()->count(3)->create();

        $response = $this->getJson('/api/stores');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    #[Test]
    public function it_shows_a_store(): void
    {
        $store = Store::factory()->create([
            'code' => 'MAG-002',
            'name' => 'Magasin Nord',
        ]);

        $response = $this->getJson("/api/stores/{$store->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $store->id)
            ->assertJsonPath('data.name', 'Magasin Nord');
    }

    #[Test]
    public function it_updates_a_store(): void
    {
        $store = Store::factory()->create();

        $response = $this->putJson("/api/stores/{$store->id}", [
            'code' => $store->code,
            'name' => 'Nom modifié',
            'address' => 'Nouvelle adresse',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Nom modifié');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'name' => 'Nom modifié',
        ]);
    }

    #[Test]
    public function it_deletes_a_store_without_dependencies(): void
    {
        $store = Store::factory()->create();

        $response = $this->deleteJson("/api/stores/{$store->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('stores', [
            'id' => $store->id,
        ]);
    }

    #[Test]
    public function it_returns_404_for_an_unknown_store(): void
    {
        $response = $this->getJson('/api/stores/999999');

        $response->assertNotFound();
    }

    #[Test]
    public function it_returns_json_validation_errors_when_creating_an_invalid_store(): void
    {
        $response = $this->postJson('/api/stores', [
            'name' => 'Magasin sans code',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }
}
