<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DivisionTaskItem extends Model
{
    protected $fillable = [
        'division_task_id',
        'item_name',
        'quantity',
        'is_prepared',
        'prepared_at',
        'prepared_by',
        'notes',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_prepared' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_prepared' => 'boolean',
            'prepared_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(DivisionTask::class, 'division_task_id');
    }

    public function preparedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }
}
