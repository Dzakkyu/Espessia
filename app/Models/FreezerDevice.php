<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreezerDevice extends Model
{
    protected $fillable = [
        'user_id', 'name', 'serial_number', 'api_token_hash',
        'target_temperature', 'hysteresis', 'temperature', 'humidity',
        'voltage', 'current', 'peltier_state', 'is_online',
        'last_seen_at', 'firmware_version',
    ];

    protected $hidden = ['api_token_hash'];

    protected function casts(): array
    {
        return [
            'target_temperature' => 'decimal:2',
            'hysteresis' => 'decimal:2',
            'temperature' => 'decimal:2',
            'humidity' => 'decimal:2',
            'voltage' => 'decimal:2',
            'current' => 'decimal:2',
            'peltier_state' => 'boolean',
            'is_online' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(FreezerReading::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(FreezerCommand::class);
    }
}
