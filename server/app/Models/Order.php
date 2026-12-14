<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['pending', 'preparing', 'ready', 'served', 'cancelled'];
    public const PAYMENT_STATUSES = ['unpaid', 'paid'];
    public const PAYMENT_METHODS = ['cash', 'telebirr', 'cbe'];

    protected $fillable = [
        'order_number',
        'dining_table_id',
        'table_label',
        'customer_name',
        'customer_phone',
        'notes',
        'status',
        'payment_status',
        'payment_method',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'float',
        ];
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
