<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerCategory extends Model
{
    protected $fillable = ['name'];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return array{customer_category_id: int|null, classification: string|null}
     */
    public static function customerPayload(?int $categoryId): array
    {
        $category = $categoryId ? static::query()->find($categoryId) : null;

        return [
            'customer_category_id' => $category?->id,
            'classification' => $category?->name,
        ];
    }
}
