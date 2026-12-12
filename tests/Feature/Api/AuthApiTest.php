<?php

namespace Tests\Feature\Api;

use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_allows_an_active_seller_to_login_with_valid_credentials(): void
    {
        $seller = Seller::factory()->create([
            'email' => 'vendeur@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'vendeur@example.com',
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Connexion réussie.')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.seller.id', $seller->id)
            ->assertJsonPath('data.seller.email', 'vendeur@example.com');

        $this->assertNotEmpty($response->json('data.token'));
    }

    #[Test]
    public function it_rejects_invalid_login_credentials(): void
    {
        Seller::factory()->create([
            'email' => 'vendeur@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->postJson('/api/login', [
            'email' => 'vendeur@example.com',
            'password' => 'WrongPassword!',
        ])
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Identifiants incorrects ou compte désactivé.'
            );
    }

    #[Test]
    public function it_prevents_inactive_sellers_from_logging_in(): void
    {
        Seller::factory()->create([
            'email' => 'inactif@example.com',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'inactif@example.com',
            'password' => 'password',
        ])
            ->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_authenticated_seller_profile(): void
    {
        $seller = Seller::factory()->create([
            'password' => 'password',
            'is_active' => true,
        ]);

        $token = $seller->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $seller->id)
            ->assertJsonPath('data.email', $seller->email);
    }

    #[Test]
    public function it_revokes_the_current_token_when_the_seller_logs_out(): void
    {
        $seller = Seller::factory()->create([
            'password' => 'password',
            'is_active' => true,
        ]);

        $token = $seller->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Déconnexion réussie.');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    // #[Test]
    // public function debug_logout(): void
    // {
    //     $seller = Seller::factory()->create([
    //         'password' => 'password',
    //         'is_active' => true,
    //     ]);

    //     $token = $seller->createToken('test-token')->plainTextToken;

    //     // Avant logout
    //     $this->assertDatabaseCount('personal_access_tokens', 1);

    //     $response = $this->withToken($token)->postJson('/api/logout');
    //     $response->assertOk();

    //     // Après logout — la BDD doit avoir 0 token
    //     $this->assertDatabaseCount('personal_access_tokens', 0);

    //     // Le token doit être introuvable
    //     $found = PersonalAccessToken::findToken($token);
    //     $this->assertNull($found, 'Le token devrait être supprimé de la BDD');
    // }
}
