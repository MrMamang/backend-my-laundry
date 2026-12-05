<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'service_name',
        'unit',
        'price_per_unit',
        'estimated_hours',
    ];

    protected function casts(): array
    {
        return [
            'price_per_unit' => 'float',
            'estimated_hours' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
