<?php

namespace App\Models;

use Database\Factories\CourierProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'is_online', 'last_latitude', 'last_longitude', 'last_location_at'])]
class CourierProfile extends Model
{
    /** @use HasFactory<CourierProfileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'last_latitude' => 'float',
            'last_longitude' => 'float',
            'last_location_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
