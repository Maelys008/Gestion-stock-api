<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'article_id' => $this->article_id,
            'quantity' => $this->quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            'is_low_stock' => $this->quantity <= $this->low_stock_threshold,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'store' => $this->whenLoaded(
                'store',
                fn () => new StoreResource($this->store)
            ),
            'article' => $this->whenLoaded(
                'article',
                fn () => new ArticleResource($this->article)
            ),

        ];
    }
}
