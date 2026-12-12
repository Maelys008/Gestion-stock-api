<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SellerResource;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Connexion d'un vendeur.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $seller = Seller::where('email', $credentials['email'])->first();

        if (
            ! $seller ||
            ! Hash::check($credentials['password'], $seller->password ?? '') ||
            ! $seller->is_active
        ) {
            return response()->json([
                'message' => 'Identifiants incorrects ou compte désactivé.',
            ], 401);
        }

        $token = $seller->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'seller' => (new SellerResource($seller->load('store')))->resolve(),
            ],
        ]);
    }

    /**
     * Déconnexion du vendeur.
     */
    // public function logout(Request $request): JsonResponse
    // {
    //     $token = $request->user()->currentAccessToken();

    //     if (!$token) {
    //         return response()->json([
    //             'message' => 'Aucun token actif.',
    //         ], 400);
    //     }

    //     $token->delete();

    //     return response()->json([
    //         'message' => 'Déconnexion réussie.',
    //     ]);
    // }
    public function logout(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }

    /**
     * Profil du vendeur connecté.
     */
    public function me(Request $request): JsonResponse
    {
        $seller = $request->user()->load('store');

        return response()->json([
            'data' => new SellerResource($seller),
        ]);
    }

    
}
