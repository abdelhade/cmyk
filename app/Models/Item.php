<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    protected $fillable = [
        'item_group_id',
        'activity_type_id',
        'name',
        'activity_type',
        'pricing_mode',
        'base_price',
        'tiers_json',
        'default_attributes_json',
        'default_wastage_percent',
        'description',
        'is_active',
        'stock_qty',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'tiers_json' => 'array',
            'default_attributes_json' => 'array',
            'default_wastage_percent' => 'decimal:2',
            'is_active' => 'boolean',
            'stock_qty' => 'decimal:3',
        ];
    }

    public function increaseStock(float $qty): void
    {
        $this->increment('stock_qty', round($qty, 3));
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ItemGroup::class, 'item_group_id');
    }

    public function activityTypeModel(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id');
    }

    public function pricingModeLabel(): string
    {
        return match ($this->pricing_mode) {
            'per_sqm' => 'بالمتر المربع',
            'tiered' => 'شرائح كمية',
            default => 'سعر ثابت',
        };
    }

    public function activityLabel(): string
    {
        return match ($this->activity_type) {
            'offset' => 'أوفست',
            'screen' => 'سلك سكرين',
            'signage' => 'يفط ولافتات',
            'digital' => 'طباعة ديجيتال',
            default => 'خامات تشغيل',
        };
    }
}
