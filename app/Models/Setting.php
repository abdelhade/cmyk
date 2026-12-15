<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $value = static::query()->whereKey($key)->value('value');

        return $value !== null && $value !== '' ? (string) $value : $default;
    }

    /**
     * @param  array<string, ?string>  $defaults
     * @return array<string, ?string>
     */
    public static function getMany(array $defaults): array
    {
        if (! Schema::hasTable('settings')) {
            return $defaults;
        }

        $stored = static::query()
            ->whereIn('key', array_keys($defaults))
            ->pluck('value', 'key')
            ->all();

        $result = [];
        foreach ($defaults as $key => $default) {
            $val = $stored[$key] ?? null;
            $result[$key] = ($val !== null && $val !== '') ? (string) $val : $default;
        }

        return $result;
    }

    /**
     * @param  array<string, ?string>  $values
     */
    public static function setMany(array $values): void
    {
        $now = now();
        $rows = [];

        foreach ($values as $key => $value) {
            $rows[] = [
                'key' => (string) $key,
                'value' => $value !== null ? trim((string) $value) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            static::query()->upsert($rows, ['key'], ['value', 'updated_at']);
        }
    }
}
