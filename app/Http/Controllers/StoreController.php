<?php

namespace App\Http\Controllers;

use App\Http\Requests\Store\StoreRequest;
use App\Http\Requests\Store\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use App\Models\Store;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $stores = Store::query()
            ->withCount(['sellers', 'stocks'])
            ->latest()
            ->paginate(15);

        return StoreResource::collection($stores);
    }

    /**
     * Store a newly created resource in storage.
     */
     public function store(StoreRequest $request): StoreResource
    {
        $store = Store::create($request->validated());

        return new StoreResource($store);
    }

    /**
     * Display the specified resource.
     */
    public function show(Store $store): StoreResource
    {
        $store->loadCount(['sellers', 'stocks']);

        return new StoreResource($store);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateStoreRequest $request,
        Store $store
    ): StoreResource {
        $store->update($request->validated());

        return new StoreResource($store->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Store $store)
    {
        $store->delete();

        return response()->noContent();
    }
}
