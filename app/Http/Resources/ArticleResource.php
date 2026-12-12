<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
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
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'price_unit' => 'cents',
            'price_display' => number_format($this->price / 100, 2, '.', '').' USD',
            'currency' => 'USD',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'stocks' => StockResource::collection(
                $this->whenLoaded('stocks')
            ),
        ];
    }
}
