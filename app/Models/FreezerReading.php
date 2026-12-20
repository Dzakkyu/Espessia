<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreezerReading extends Model
{
    protected $fillable = [
        'freezer_device_id', 'temperature', 'humidity',
        'voltage', 'current', 'peltier_state',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'humidity' => 'decimal:2',
            'voltage' => 'decimal:2',
            'current' => 'decimal:2',
            'peltier_state' => 'boolean',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(FreezerDevice::class, 'freezer_device_id');
    }
}
