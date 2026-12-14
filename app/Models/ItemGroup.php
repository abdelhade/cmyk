<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemGroup extends Model
{
    protected $fillable = ['parent_id', 'activity_type_id', 'name', 'activity_type'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ItemGroup::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ItemGroup::class, 'parent_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function activityTypeModel(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id');
    }
}
