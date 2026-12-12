<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Création des magasins
        $store1 = Store::firstOrCreate(
            ['code' => 'MAG-COT-01'],
            [
                'name' => 'Magasin Centre',
                'address' => 'Centre-ville',
            ]
        );

        $store2 = Store::firstOrCreate(
            ['code' => 'MAG-COT-02'],
            [
                'name' => 'Magasin Nord',
                'address' => 'Quartier Nord',
            ]
        );

        // 2. Création des vendeurs
        $seller1 = Seller::firstOrCreate(
            ['email' => 'vendeur1@example.com'],
            [
                'store_id' => $store1->id,
                'first_name' => 'Jean',
                'last_name' => 'Koffi',
                'password' => 'password',
                'is_active' => true,
            ]
        );

        $seller2 = Seller::firstOrCreate(
            ['email' => 'vendeur2@example.com'],
            [
                'store_id' => $store2->id,
                'first_name' => 'Marie',
                'last_name' => 'Adjovi',
                'password' => 'password',
                'is_active' => true,
            ]
        );

        Seller::whereNull('password')->update([
            'password' => Hash::make('password'),
        ]);

        // 3. Création des articles
        $article1 = Article::firstOrCreate(
            ['sku' => 'ART-001'],
            [
                'name' => 'Clavier USB',
                'description' => 'Clavier USB standard',
                'price' => 1500,
            ]
        );

        $article2 = Article::firstOrCreate(
            ['sku' => 'ART-002'],
            [
                'name' => 'Souris USB',
                'description' => 'Souris optique USB',
                'price' => 1000,
            ]
        );

        // 4. Création des stocks initiaux
        Stock::updateOrCreate(
            [
                'store_id' => $store1->id,
                'article_id' => $article1->id,
            ],
            [
                'quantity' => 50,
                'low_stock_threshold' => 10,
            ]
        );

        Stock::updateOrCreate(
            [
                'store_id' => $store1->id,
                'article_id' => $article2->id,
            ],
            [
                'quantity' => 30,
                'low_stock_threshold' => 5,
            ]
        );

        Stock::updateOrCreate(
            [
                'store_id' => $store2->id,
                'article_id' => $article1->id,
            ],
            [
                'quantity' => 20,
                'low_stock_threshold' => 8,
            ]
        );

        Stock::updateOrCreate(
            [
                'store_id' => $store2->id,
                'article_id' => $article2->id,
            ],
            [
                'quantity' => 0,
                'low_stock_threshold' => 5,
            ]
        );
    }
}
