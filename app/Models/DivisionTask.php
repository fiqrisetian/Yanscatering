<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DivisionTask extends Model
{
    public const STATUS_NOT_STARTED = 'belum_mulai';

    public const STATUS_IN_PROGRESS = 'berjalan';

    public const STATUS_COMPLETED = 'selesai';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_NOT_STARTED => 'Belum dimulai',
        self::STATUS_IN_PROGRESS => 'Sedang dikerjakan',
        self::STATUS_COMPLETED => 'Selesai',
    ];

    protected $fillable = [
        'assigned_user_id',
        'created_by',
        'order_id',
        'title',
        'description',
        'due_date',
        'status',
        'division_notes',
        'updated_by',
        'completed_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_NOT_STARTED,
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DivisionTaskItem::class);
    }

    public function preparedPercentage(): int
    {
        $total = $this->items_count ?? $this->items->count();

        if ($total === 0) {
            return $this->status === self::STATUS_COMPLETED ? 100 : ($this->status === self::STATUS_IN_PROGRESS ? 50 : 0);
        }

        $prepared = $this->prepared_items_count ?? $this->items->where('is_prepared', true)->count();

        return (int) round(($prepared / $total) * 100);
    }
}
