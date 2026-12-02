<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $groups = ItemGroup::with('parent')->orderBy('parent_id')->orderBy('name')->get();
        $items = Item::with('group')->orderBy('activity_type')->orderBy('name')->get();

        return view('admin.items', compact('groups', 'items'));
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:item_groups,id'],
            'activity_type' => ['required', 'in:offset,screen,signage,digital,raw_material'],
        ]);

        ItemGroup::create($data);

        return back()->with('success', 'تمت إضافة مجموعة الأصناف بنجاح.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_group_id' => ['required', 'exists:item_groups,id'],
            'name' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'in:offset,screen,signage,digital'],
            'pricing_mode' => ['required', 'in:fixed,per_sqm,tiered'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'tiers_text' => ['nullable', 'string'],
            'default_wastage_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
        ]);

        $tiers = null;
        if ($data['pricing_mode'] === 'tiered' && ! empty($data['tiers_text'])) {
            $tiers = collect(explode("\n", str_replace("\r", '', $data['tiers_text'])))
                ->map(function (string $line) {
                    $parts = array_map('trim', explode(':', $line));
                    if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                        return ['min_qty' => (int) $parts[0], 'price' => (float) $parts[1]];
                    }

                    return null;
                })
                ->filter()
                ->values()
                ->all();
        }

        Item::create([
            'item_group_id' => $data['item_group_id'],
            'name' => $data['name'],
            'activity_type' => $data['activity_type'],
            'pricing_mode' => $data['pricing_mode'],
            'base_price' => $data['base_price'],
            'tiers_json' => $tiers,
            'default_wastage_percent' => $data['default_wastage_percent'] ?? PricingService::defaultWastageForActivity($data['activity_type']),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'تمت إضافة الصنف للكتالوج بنجاح.');
    }
}
