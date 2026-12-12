<?php

namespace App\Models;

use Database\Factories\WeddingDivisionAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeddingDivisionAssignment extends Model
{
    /** @use HasFactory<WeddingDivisionAssignmentFactory> */
    use HasFactory;

    protected $fillable = [
        'wedding_event_id',
        'user_id',
        'name',
        'leader_name',
        'leader_phone',
        'responsibilities',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function weddingEvent(): BelongsTo
    {
        return $this->belongsTo(WeddingEvent::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WeddingTask::class, 'division_assignment_id');
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(WeddingInventoryItem::class, 'division_assignment_id');
    }
}
