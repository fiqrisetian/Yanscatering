<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = ['name', 'description', 'menu_groups', 'price', 'is_active'];

    protected $casts = [
        'menu_groups' => 'array',
        'is_active' => 'boolean',
    ];

    protected $appends = ['menu_options', 'normalized_menu_groups'];

    public function getMenuOptionsAttribute(): array
    {
        $groupMenuOptions = collect($this->normalized_menu_groups)
            ->flatMap(fn (array $group): array => $group['menus'] ?? [])
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($groupMenuOptions !== []) {
            return $groupMenuOptions;
        }

        $lines = preg_split('/\R/u', $this->description ?? '') ?: [];

        return collect($lines)
            ->map(static fn (string $line): string => self::normalizeMenuOption($line))
            ->filter()
            ->values()
            ->all();
    }

    public function getNormalizedMenuGroupsAttribute(): array
    {
        return collect($this->menu_groups ?? [])
            ->map(static function (array $group): array {
                $menus = collect($group['menus'] ?? [])
                    ->filter(static fn (mixed $menu): bool => is_string($menu))
                    ->map(static fn (string $menu): string => self::normalizeMenuOption($menu))
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'name' => self::normalizeMenuOption((string) ($group['name'] ?? '')),
                    'percentage' => (int) ($group['percentage'] ?? 0),
                    'menus' => $menus,
                ];
            })
            ->filter(fn (array $group): bool => $group['menus'] !== [])
            ->values()
            ->all();
    }

    public static function normalizeMenuOption(string $menu): string
    {
        $menu = preg_replace('/\p{Cf}+/u', '', $menu) ?? $menu;

        return trim(preg_replace('/^\s*(?:\d+[.)-]?\s+|[-*]\s*)/u', '', $menu) ?? $menu);
    }

    public function selectedMenuGroups(array $selectedMenus): array
    {
        return collect($this->normalized_menu_groups)
            ->map(function (array $group) use ($selectedMenus): array {
                return [
                    'name' => $group['name'],
                    'percentage' => (int) $group['percentage'],
                    'menus' => array_values(array_intersect($group['menus'], $selectedMenus)),
                ];
            })
            ->filter(fn (array $group): bool => $group['menus'] !== [])
            ->values()
            ->all();
    }
}
