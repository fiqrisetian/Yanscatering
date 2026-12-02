<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = ['name', 'description', 'price', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected $appends = ['menu_options'];

    public function getMenuOptionsAttribute(): array
    {
        $lines = preg_split('/\R/u', $this->description ?? '') ?: [];

        return collect($lines)
            ->map(static function (string $line): string {
                return trim(preg_replace('/^\s*(?:\d+[.)-]?|[-*])\s*/u', '', $line) ?? $line);
            })
            ->filter()
            ->values()
            ->all();
    }
}
