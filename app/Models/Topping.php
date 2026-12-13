<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topping extends Model
{
    public $timestamps = false;

    protected $fillable = ['topping_name', 'category', 'price', 'color_hex', 'image_url', 'is_available'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    public function orderItemToppings(): HasMany
    {
        return $this->hasMany(OrderItemTopping::class);
    }
}
