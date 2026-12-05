<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'customer_id',
        'service_id',
        'weight_or_qty',
        'total_price',
        'status',
        'is_delivery',
        'pickup_latitude',
        'pickup_longitude',
        'address_notes',
    ];

    protected function casts(): array
    {
        return [
            'weight_or_qty' => 'float',
            'total_price' => 'float',
            'is_delivery' => 'boolean',
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('id');
    }
}
