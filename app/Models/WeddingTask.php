<?php

namespace App\Models;

use Database\Factories\WeddingTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeddingTask extends Model
{
    /** @use HasFactory<WeddingTaskFactory> */
    use HasFactory;

    public const STATUSES = [
        'belum_mulai' => 'Belum dimulai',
        'berjalan' => 'Sedang dikerjakan',
        'selesai' => 'Selesai',
    ];

    public const STATUS_NOT_STARTED = 'belum_mulai';

    public const STATUS_COMPLETED = 'selesai';

    protected $fillable = [
        'wedding_event_id',
        'division_assignment_id',
        'title',
        'due_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'due_date' => 'date',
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
