<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ToppingResource extends JsonResource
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
            'topping_name' => $this->topping_name,
            'category' => $this->category,
            'price' => (int) $this->price,
            'stock' => (int) $this->stock,
            'color_hex' => $this->color_hex,
            'image_url' => $this->image_url,
            'is_available' => (bool) $this->is_available,
        ];
    }
}
