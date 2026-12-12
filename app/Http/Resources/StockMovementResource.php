<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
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
            'operation_id' => $this->operation_id,
            'store_id' => $this->store_id,
            'article_id' => $this->article_id,
            'type' => $this->type?->value,
            'quantity' => $this->quantity,
            'stock_after' => $this->stock_after,
            'created_at' => $this->created_at,

            'store' => $this->whenLoaded(
                'store',
                fn () => new StoreResource($this->store)
            ),

            'article' => $this->whenLoaded(
                'article',
                fn () => new ArticleResource($this->article)
            ),

            'operation' => $this->whenLoaded(
                'operation',
                fn () => [
                    'id' => $this->operation->id,
                    'type' => $this->operation->type?->value,
                    'reason' => $this->operation->reason,
                ]
            ),
        ];
    }
}
