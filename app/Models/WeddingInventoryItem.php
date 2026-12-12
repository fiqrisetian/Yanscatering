<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeddingInventoryItem extends Model
{
    public const RETURN_STATUSES = [
        'belum_diperiksa' => 'Belum diperiksa',
        'lengkap' => 'Lengkap',
        'tidak_lengkap' => 'Tidak lengkap',
    ];

    protected $fillable = [
        'wedding_event_id',
        'division_assignment_id',
        'section_name',
        'section_description',
        'item_name',
        'quantity',
        'required_quantity',
        'is_brought',
        'return_status',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'is_brought' => 'boolean',
    ];

    public function weddingEvent(): BelongsTo
    {
        return $this->belongsTo(WeddingEvent::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(WeddingDivisionAssignment::class, 'division_assignment_id');
    }
}
