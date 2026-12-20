<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreezerCommand extends Model
{
    protected $fillable = [
        'freezer_device_id', 'created_by', 'action', 'payload', 'status', 'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(FreezerDevice::class, 'freezer_device_id');
    }
}
