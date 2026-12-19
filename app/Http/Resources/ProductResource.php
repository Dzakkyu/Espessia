<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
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
            'flavor_name' => $this->flavor_name,
            'description' => $this->description,
            'base_price' => (int) $this->base_price,
            'stock' => (int) $this->stock,
            'color_hex' => $this->color_hex,
            'image_url' => $this->image_url,
            'is_available' => (bool) $this->is_available,
            'type' => $this->type,
        ];
    }
}
