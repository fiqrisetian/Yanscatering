<?php

namespace App\Models;

use Database\Factories\WeddingEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeddingEvent extends Model
{
    /** @use HasFactory<WeddingEventFactory> */
    use HasFactory;

    public const PREPARATION_TASKS = [
        ['title' => 'Konfirmasi rundown, lokasi, dan akses venue', 'days_before' => 14],
        ['title' => 'Finalisasi jumlah tamu, menu, dan kebutuhan porsi', 'days_before' => 7],
        ['title' => 'Pastikan kebutuhan perlengkapan dan area pelayanan', 'days_before' => 5],
        ['title' => 'Koordinasikan produksi, pengiriman, dan waktu setup', 'days_before' => 3],
        ['title' => 'Konfirmasi kebutuhan akhir dengan klien dan venue', 'days_before' => 2],
        ['title' => 'Briefing leader divisi dan kru operasional', 'days_before' => 1],
        ['title' => 'Periksa menu, perlengkapan, dan kesiapan tim', 'days_before' => 1],
    ];

    protected $fillable = ['order_id', 'bride_name', 'groom_name', 'loading_schedule'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(WeddingDivisionAssignment::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WeddingTask::class);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(WeddingInventoryItem::class);
    }

    public function createInitialPreparationTasks(Order $order): void
    {
        foreach (self::PREPARATION_TASKS as $preparationTask) {
            $this->tasks()->create([
                'title' => $preparationTask['title'],
                'due_date' => $order->event_date->copy()->subDays($preparationTask['days_before']),
                'status' => WeddingTask::STATUS_NOT_STARTED,
            ]);
        }
    }
}
