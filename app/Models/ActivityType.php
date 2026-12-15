<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ActivityType extends Model
{
    public const DEFAULT_ORDER_ACTIVITIES = [
        'offset' => 'أوفست',
        'screen' => 'سلك سكرين',
        'signage' => 'يفط ولافتات',
        'digital' => 'طباعة ديجيتال',
    ];

    /** @var array<string, string>|null */
    private static ?array $slugLabelsCache = null;

    protected $fillable = ['name', 'slug', 'description', 'is_active', 'sort_order'];

    protected static function booted(): void
    {
        static::saved(fn () => self::$slugLabelsCache = null);
        static::deleted(fn () => self::$slugLabelsCache = null);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(ItemGroup::class);
    }

    /**
     * Active order-capable activities keyed by slug => display name.
     *
     * @return array<string, string>
     */
    public static function orderSlugMap(): array
    {
        if (! Schema::hasTable('activity_types')) {
            return self::DEFAULT_ORDER_ACTIVITIES;
        }

        $rows = static::query()
            ->where('is_active', true)
            ->where('slug', '!=', 'raw_material')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'slug')
            ->all();

        return $rows !== [] ? $rows : self::DEFAULT_ORDER_ACTIVITIES;
    }

    /**
     * @return list<string>
     */
    public static function allowedOrderSlugs(): array
    {
        return array_keys(self::orderSlugMap());
    }

    public static function labelFor(string $slug): string
    {
        if (self::$slugLabelsCache === null) {
            $defaults = self::DEFAULT_ORDER_ACTIVITIES + ['raw_material' => 'خامات تشغيل'];

            self::$slugLabelsCache = Schema::hasTable('activity_types')
                ? (static::query()->pluck('name', 'slug')->all() + $defaults)
                : $defaults;
        }

        return self::$slugLabelsCache[$slug] ?? $slug;
    }
}
