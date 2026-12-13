<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemTopping extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_item_id', 'topping_id', 'unit_topping_price'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function topping(): BelongsTo
    {
        return $this->belongsTo(Topping::class);
    }
}
