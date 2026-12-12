<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Http\Requests\Article\ArticleRequest;
use App\Http\Requests\Seller\SellerRequest;
use App\Http\Requests\StockOperation\IndexStockOperationRequest;
use App\Http\Requests\StockOperation\SaleRequest;
use App\Http\Requests\StockOperation\SupplyRequest;
use App\Http\Requests\StockOperation\TransferRequest;
use App\Http\Requests\Store\StoreRequest;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\SellerResource;
use App\Http\Resources\StockMovementResource;
use App\Http\Resources\StockOperationResource;
use App\Http\Resources\StockResource;
use App\Http\Resources\StoreResource;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResourcesAndValidationsTest extends TestCase
{
    use RefreshDatabase;

    // =====================================================================
    // PARTIE 1 — TESTS DES RESOURCES (sérialisation JSON)
    // =====================================================================

    #[Test]
    public function store_resource_serializes_correctly(): void
    {
        $store = Store::factory()->create([
            'code' => 'MAG-TEST',
            'name' => 'Magasin Test',
            'address' => 'Rue Test',
        ]);

        $data = StoreResource::make($store)->resolve();

        $this->assertSame($store->id, $data['id']);
        $this->assertSame('MAG-TEST', $data['code']);
        $this->assertSame('Magasin Test', $data['name']);
        $this->assertSame('Rue Test', $data['address']);
        $this->assertArrayHasKey('created_at', $data);
        $this->assertArrayNotHasKey('sellers', $data); // non chargé
        $this->assertArrayNotHasKey('stocks', $data);  // non chargé
    }

    #[Test]
    public function store_resource_includes_relations_when_loaded(): void
    {
        $store = Store::factory()->create();
        Seller::factory()->create(['store_id' => $store->id]);
        Stock::factory()->create(['store_id' => $store->id]);

        $store->load('sellers', 'stocks');
        $data = StoreResource::make($store)->resolve();

        $this->assertArrayHasKey('sellers', $data);
        $this->assertArrayHasKey('stocks', $data);
        $this->assertCount(1, $data['sellers']);
        $this->assertCount(1, $data['stocks']);
    }

    #[Test]
    public function seller_resource_serializes_correctly(): void
    {
        $store = Store::factory()->create();
        $seller = Seller::factory()->create([
            'store_id' => $store->id,
            'first_name' => 'Jean',
            'last_name' => 'Koffi',
            'email' => 'jean@test.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $data = SellerResource::make($seller)->resolve();

        $this->assertSame('Jean', $data['first_name']);
        $this->assertSame('Koffi', $data['last_name']);
        $this->assertSame('Jean Koffi', $data['full_name']); // champ dérivé
        $this->assertSame('jean@test.com', $data['email']);
        $this->assertTrue($data['is_active']);
        $this->assertArrayNotHasKey('store', $data);
    }

    #[Test]
    public function article_resource_serializes_correctly(): void
    {
        $article = Article::factory()->create([
            'sku' => 'ART-TEST',
            'name' => 'Clavier',
            'price' => 1500,
        ]);

        $data = ArticleResource::make($article)->resolve();

        $this->assertSame('ART-TEST', $data['sku']);
        $this->assertSame(1500, $data['price']);
        $this->assertSame('USD', $data['currency']);
    }

    #[Test]
    public function stock_resource_calculates_is_low_stock(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        // Cas 1 : quantité > seuil → pas d'alerte
        $stockOk = Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 50,
            'low_stock_threshold' => 10,
        ]);
        $dataOk = StockResource::make($stockOk)->resolve();
        $this->assertFalse($dataOk['is_low_stock']);

        // Cas 2 : quantité <= seuil → alerte
        $stockLow = Stock::factory()->create([
            'store_id' => $store->id,
            'article_id' => Article::factory()->create()->id,
            'quantity' => 5,
            'low_stock_threshold' => 10,
        ]);
        $dataLow = StockResource::make($stockLow)->resolve();
        $this->assertTrue($dataLow['is_low_stock']);
    }

    #[Test]
    public function stock_operation_resource_serializes_type_as_string(): void
    {
        $operation = StockOperation::create([
            'id' => (string) Str::uuid(),
            'type' => StockOperationType::SUPPLY,
            'reason' => 'Test supply',
        ]);

        $data = StockOperationResource::make($operation)->resolve();

        $this->assertSame('supply', $data['type']); // valeur de l'enum
        $this->assertSame('Test supply', $data['reason']);
    }

    #[Test]
    public function stock_movement_resource_serializes_correctly(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $operation = StockOperation::create([
            'id' => (string) Str::uuid(),
            'type' => StockOperationType::SUPPLY,
        ]);

        $movement = StockMovement::create([
            'operation_id' => $operation->id,
            'store_id' => $store->id,
            'article_id' => $article->id,
            'type' => StockMovementType::IN,
            'quantity' => 10,
            'stock_after' => 10,
        ]);

        $data = StockMovementResource::make($movement)->resolve();

        $this->assertSame('in', $data['type']);
        $this->assertSame(10, $data['quantity']);
        $this->assertSame(10, $data['stock_after']);
    }

    // =====================================================================
    // PARTIE 2 — TESTS DES VALIDATIONS (Form Requests)
    // =====================================================================

    // ---------- STORE ----------

    #[Test]
    public function store_request_accepts_valid_data(): void
    {
        $validator = Validator::make([
            'code' => 'MAG-NEW',
            'name' => 'Nouveau magasin',
            'address' => 'Rue X',
        ], (new StoreRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function store_request_rejects_missing_code(): void
    {
        $validator = Validator::make([
            'name' => 'Sans code',
        ], (new StoreRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('code'));
    }

    #[Test]
    public function store_request_rejects_duplicate_code(): void
    {
        Store::factory()->create(['code' => 'MAG-DUP']);

        $validator = Validator::make([
            'code' => 'MAG-DUP',
            'name' => 'Doublon',
        ], (new StoreRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('code'));
    }

    // ---------- SELLER ----------

    #[Test]
    public function seller_request_accepts_valid_data(): void
    {
        $store = Store::factory()->create();

        $validator = Validator::make([
            'store_id' => $store->id,
            'first_name' => 'Jean',
            'last_name' => 'Koffi',
            'email' => 'new@test.com',
            'password' => 'password',
        ], (new SellerRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function seller_request_rejects_invalid_store(): void
    {
        $validator = Validator::make([
            'store_id' => 9999,
            'first_name' => 'Jean',
            'last_name' => 'Koffi',
            'email' => 'new@test.com',
        ], (new SellerRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('store_id'));
    }

    #[Test]
    public function seller_request_rejects_duplicate_email(): void
    {
        Seller::factory()->create(['email' => 'dup@test.com']);
        $store = Store::factory()->create();

        $validator = Validator::make([
            'store_id' => $store->id,
            'first_name' => 'Jean',
            'last_name' => 'Koffi',
            'email' => 'dup@test.com',
        ], (new SellerRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('email'));
    }

    // ---------- ARTICLE ----------

    #[Test]
    public function article_request_accepts_valid_data(): void
    {
        $validator = Validator::make([
            'sku' => 'ART-NEW',
            'name' => 'Article',
            'price' => 1500,
        ], (new ArticleRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function article_request_rejects_negative_price(): void
    {
        $validator = Validator::make([
            'sku' => 'ART-NEG',
            'name' => 'Article',
            'price' => -100,
        ], (new ArticleRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('price'));
    }

    #[Test]
    public function article_request_rejects_duplicate_sku(): void
    {
        Article::factory()->create(['sku' => 'ART-DUP']);

        $validator = Validator::make([
            'sku' => 'ART-DUP',
            'name' => 'Article',
            'price' => 1000,
        ], (new ArticleRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('sku'));
    }

    // ---------- STOCK OPERATION : SUPPLY ----------

    #[Test]
    public function supply_request_accepts_valid_data(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $validator = Validator::make([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 10,
        ], (new SupplyRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function supply_request_rejects_zero_quantity(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $validator = Validator::make([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 0,
        ], (new SupplyRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('quantity'));
    }

    // ---------- STOCK OPERATION : SALE ----------

    #[Test]
    public function sale_request_accepts_valid_data(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();
        $seller = Seller::factory()->create(['store_id' => $store->id]);

        $validator = Validator::make([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'seller_id' => $seller->id,
            'quantity' => 5,
        ], (new SaleRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function sale_request_rejects_missing_seller(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $validator = Validator::make([
            'store_id' => $store->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ], (new SaleRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('seller_id'));
    }

    // ---------- STOCK OPERATION : TRANSFER ----------

    #[Test]
    public function transfer_request_accepts_valid_data(): void
    {
        $store1 = Store::factory()->create();
        $store2 = Store::factory()->create();
        $article = Article::factory()->create();

        $validator = Validator::make([
            'from_store_id' => $store1->id,
            'to_store_id' => $store2->id,
            'article_id' => $article->id,
            'quantity' => 5,
        ], (new TransferRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function transfer_request_rejects_same_store(): void
    {
        $store = Store::factory()->create();
        $article = Article::factory()->create();

        $validator = Validator::make([
            'from_store_id' => $store->id,
            'to_store_id' => $store->id,  // même store → refus
            'article_id' => $article->id,
            'quantity' => 5,
        ], (new TransferRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('to_store_id'));
    }

    #[Test]
    public function transfer_request_rejects_zero_quantity(): void
    {
        $store1 = Store::factory()->create();
        $store2 = Store::factory()->create();
        $article = Article::factory()->create();

        $validator = Validator::make([
            'from_store_id' => $store1->id,
            'to_store_id' => $store2->id,
            'article_id' => $article->id,
            'quantity' => 0,
        ], (new TransferRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('quantity'));
    }

    #[Test]
    public function stock_operation_index_accepts_to_without_from(): void
    {
        $request = IndexStockOperationRequest::create(
            '/api/stock-operations?to=2026-12-31',
            'GET'
        );

        $validator = Validator::make(
            $request->query(),
            $request->rules()
        );

        $this->assertTrue($validator->passes());
    }
}
