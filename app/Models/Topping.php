<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topping extends Model
{
    public $timestamps = false;

    protected $fillable = ['topping_name', 'category', 'price', 'stock', 'color_hex', 'image_url', 'image_data', 'image_mime', 'is_available'];

    protected $hidden = ['image_data', 'image_mime'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->exists && $this->image_data !== null
            ? route('toppings.image', $this)
            : '');
    }

    public function orderItemToppings(): HasMany
    {
        return $this->hasMany(OrderItemTopping::class);
    }
}
