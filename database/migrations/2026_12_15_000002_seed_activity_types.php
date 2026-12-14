<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\ActivityType;
use App\Models\Item;
use App\Models\ItemGroup;

return new class extends Migration
{
    public function up(): void
    {
        $activities = [
            ['name' => 'طباعة ديجيتال',      'slug' => 'digital',      'sort_order' => 1],
            ['name' => 'أوفست',               'slug' => 'offset',       'sort_order' => 2],
            ['name' => 'يفط ولافتات',         'slug' => 'signage',      'sort_order' => 3],
            ['name' => 'سلك سكرين',           'slug' => 'screen',       'sort_order' => 4],
            ['name' => 'خامات تشغيل',         'slug' => 'raw_material', 'sort_order' => 5],
        ];

        foreach ($activities as $data) {
            $at = ActivityType::create(array_merge($data, ['is_active' => true]));

            // ربط الأصناف الموجودة
            Item::where('activity_type', $data['slug'])->update(['activity_type_id' => $at->id]);
            ItemGroup::where('activity_type', $data['slug'])->update(['activity_type_id' => $at->id]);
        }
    }

    public function down(): void
    {
        Item::query()->update(['activity_type_id' => null]);
        ItemGroup::query()->update(['activity_type_id' => null]);
        ActivityType::query()->delete();
    }
};
