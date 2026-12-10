<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'menu_id', 'package_id', 'item_name', 'item_description',
        'unit_price', 'quantity', 'subtotal', 'service_label', 'service_date', 'service_time',
        'selected_menu_names', 'selected_menu_groups',
    ];

    protected $casts = [
        'service_date' => 'date',
        'selected_menu_names' => 'array',
        'selected_menu_groups' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
