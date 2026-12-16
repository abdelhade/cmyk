<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ItemGroup;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $paperGroup = ItemGroup::firstOrCreate(
            ['name' => 'مطبوعات ورقية', 'parent_id' => null],
            ['activity_type' => 'offset']
        );
        $cardsSubGroup = ItemGroup::firstOrCreate(
            ['name' => 'كروت وفلايرات', 'parent_id' => $paperGroup->id],
            ['activity_type' => 'offset']
        );
        $screenGroup = ItemGroup::firstOrCreate(
            ['name' => 'سلك سكرين وهدايا', 'parent_id' => null],
            ['activity_type' => 'screen']
        );
        $signageGroup = ItemGroup::firstOrCreate(
            ['name' => 'يفط ولافتات', 'parent_id' => null],
            ['activity_type' => 'signage']
        );
        ItemGroup::firstOrCreate(
            ['name' => 'خامات تشغيل', 'parent_id' => null],
            ['activity_type' => 'raw_material']
        );

        Item::firstOrCreate(
            ['name' => 'فلاير A4 كوشيه 150 جم'],
            [
                'item_group_id' => $cardsSubGroup->id,
                'activity_type' => 'offset',
                'pricing_mode' => 'tiered',
                'base_price' => 2.20,
                'tiers_json' => [
                    ['min_qty' => 500, 'price' => 2.20],
                    ['min_qty' => 1000, 'price' => 1.90],
                    ['min_qty' => 2000, 'price' => 1.70],
                ],
                'default_attributes_json' => [
                    'المقاس' => 'A4',
                    'نوع الورق' => 'كوشيه',
                    'الجراماج' => '150 جم',
                    'الألوان' => '4 لون CMYK',
                    'التشطيب' => 'سلوفان مط',
                ],
                'default_wastage_percent' => 5.00,
                'description' => 'طباعة أوفست عالية الدقة مع إمكانية السلوفان.',
            ]
        );

        Item::firstOrCreate(
            ['name' => 'كروت شخصية 350 جم'],
            [
                'item_group_id' => $cardsSubGroup->id,
                'activity_type' => 'offset',
                'pricing_mode' => 'tiered',
                'base_price' => 0.85,
                'tiers_json' => [
                    ['min_qty' => 500, 'price' => 0.85],
                    ['min_qty' => 1000, 'price' => 0.70],
                ],
                'default_attributes_json' => [
                    'المقاس' => '9×5 سم',
                    'نوع الورق' => 'كوشيه 350 جم',
                    'الألوان' => 'CMYK وجهين',
                    'التجليد/السلوفان' => 'سلوفان مط',
                ],
                'default_wastage_percent' => 5.00,
            ]
        );

        Item::firstOrCreate(
            ['name' => 'تيشيرت مطبوع سلك سكرين'],
            [
                'item_group_id' => $screenGroup->id,
                'activity_type' => 'screen',
                'pricing_mode' => 'tiered',
                'base_price' => 24.00,
                'tiers_json' => [
                    ['min_qty' => 50, 'price' => 24.00],
                    ['min_qty' => 200, 'price' => 18.50],
                ],
                'default_attributes_json' => [
                    'نوع السطح' => 'قماش قطن',
                    'أبعاد الطباعة' => '25×30 سم',
                    'عدد ألوان الشبلونة' => '2 لون',
                ],
                'default_wastage_percent' => 3.00,
            ]
        );

        Item::firstOrCreate(
            ['name' => 'يفطة فليكس مضيئة LED'],
            [
                'item_group_id' => $signageGroup->id,
                'activity_type' => 'signage',
                'pricing_mode' => 'per_sqm',
                'base_price' => 475.00,
                'default_attributes_json' => [
                    'الخامة' => 'فليكس مضيء',
                    'الإضاءة' => 'LED',
                    'الشاسيه' => 'حديد مجلفن',
                    'التركيب' => 'شامل التركيب',
                ],
                'default_wastage_percent' => 2.00,
            ]
        );
    }
}
