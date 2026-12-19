<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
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
            'order_code' => $this->order_code,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'delivery_method' => $this->delivery_method,
            'pickup_point' => $this->pickup_point,
            'total_amount' => (int) $this->total_amount,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item): array => [
                'id' => $item->id,
                'quantity' => (int) $item->quantity,
                'unit_base_price' => (int) $item->unit_base_price,
                'subtotal' => (int) $item->subtotal,
                'product' => $item->product ? new ProductResource($item->product) : null,
                'toppings' => $item->toppings->map(fn ($topping): array => [
                    'id' => $topping->topping_id,
                    'name' => $topping->topping?->topping_name,
                    'unit_price' => (int) $topping->unit_topping_price,
                ]),
            ])),
        ];
    }
}
