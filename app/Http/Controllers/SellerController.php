<?php

namespace App\Http\Controllers;

use App\Http\Requests\Seller\SellerRequest;
use App\Http\Requests\Seller\UpdateSellerRequest;
use App\Http\Resources\SellerResource;
use App\Models\Seller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SellerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $sellers = Seller::query()
            ->with('store')
            ->latest()
            ->paginate(15);

        return SellerResource::collection($sellers);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SellerRequest $request): SellerResource
    {
        $seller = Seller::create($request->validated());

        $seller->load('store');

        return new SellerResource($seller);
    }

    /**
     * Display the specified resource.
     */
    public function show(Seller $seller): SellerResource
    {
        $seller->load('store');

        return new SellerResource($seller);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateSellerRequest $request,
        Seller $seller
    ): SellerResource {
        $seller->update($request->validated());

        $seller->refresh()->load('store');

        return new SellerResource($seller);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Seller $seller)
    {
        $seller->delete();

        return response()->noContent();
    }
}
