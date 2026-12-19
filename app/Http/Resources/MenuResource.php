<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'products' => ProductResource::collection($this->resource['products']),
            'default_products' => ProductResource::collection($this->resource['default_products']),
            'toppings' => ToppingResource::collection($this->resource['toppings']),
        ];
    }
}
