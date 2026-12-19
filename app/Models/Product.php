<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['flavor_name', 'description', 'base_price', 'stock', 'color_hex', 'image_url', 'image_data', 'image_mime', 'is_available', 'type'];

    protected $hidden = ['image_data', 'image_mime'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->exists && $this->image_data !== null
            ? route('products.image', $this)
            : '');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
