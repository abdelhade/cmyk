<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Services\PricingService;
use App\View\Pages\Admin\Groups\Index as GroupsIndex;
use App\View\Pages\Admin\Items\Create;
use App\View\Pages\Admin\Items\Edit;
use App\View\Pages\Admin\Items\GroupCreate;
use App\View\Pages\Admin\Items\GroupEdit;
use App\View\Pages\Admin\Items\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const SORTABLE = ['name', 'activity_type', 'pricing_mode', 'base_price', 'default_wastage_percent', 'created_at'];

    public function index(Request $request): Index
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $groups = ItemGroup::with('parent')->orderBy('parent_id')->orderBy('name')->get();

        $items = Item::query()
            ->with('group.parent')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)
                        ->orWhere('description', 'like', $q);
                });
            })
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', $request->string('activity_type')))
            ->when($request->filled('pricing_mode'), fn ($q) => $q->where('pricing_mode', $request->string('pricing_mode')))
            ->when($request->filled('group_id'), fn ($q) => $q->where('item_group_id', $request->integer('group_id')))
            ->when($request->filled('status'), function ($query) use ($request) {
                if ($request->string('status') === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->string('status') === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->get();

        return new Index(
            items: $items,
            groups: $groups,
            filters: [
                'q' => $request->string('q')->toString(),
                'activity_type' => $request->string('activity_type')->toString(),
                'pricing_mode' => $request->string('pricing_mode')->toString(),
                'group_id' => $request->string('group_id')->toString(),
                'status' => $request->string('status')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function create(): Create
    {
        $groups = ItemGroup::with('parent')->orderBy('parent_id')->orderBy('name')->get();

        return new Create(groups: $groups);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $this->validatedItem($request);
        Item::create($this->itemPayload($data));

        return redirect()
            ->route('admin.items.index')
            ->with('success', 'تمت إضافة الصنف للكتالوج بنجاح.');
    }

    public function edit(Item $item): Edit
    {
        $groups = ItemGroup::with('parent')->orderBy('parent_id')->orderBy('name')->get();

        return new Edit(item: $item, groups: $groups);
    }

    public function updateItem(Request $request, Item $item): RedirectResponse
    {
        $data = $this->validatedItem($request);
        $item->update($this->itemPayload($data));

        return redirect()
            ->route('admin.items.index')
            ->with('success', 'تم تحديث الصنف بنجاح.');
    }

    public function groupsIndex(Request $request): GroupsIndex
    {
        $groups = ItemGroup::query()
            ->with(['parent', 'children'])
            ->withCount('items')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where('name', 'like', $q);
            })
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', $request->string('activity_type')))
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();

        return new GroupsIndex(
            groups: $groups,
            filters: [
                'q' => $request->string('q')->toString(),
                'activity_type' => $request->string('activity_type')->toString(),
            ],
        );
    }

    public function createGroup(): GroupCreate
    {
        $groups = ItemGroup::with('parent')->orderBy('parent_id')->orderBy('name')->get();

        return new GroupCreate(groups: $groups);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $this->validatedGroup($request);
        ItemGroup::create($data);

        return redirect()
            ->route('admin.groups.index')
            ->with('success', 'تمت إضافة مجموعة الأصناف بنجاح.');
    }

    public function editGroup(ItemGroup $itemGroup): GroupEdit
    {
        $groups = ItemGroup::with('parent')
            ->where('id', '!=', $itemGroup->id)
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();

        return new GroupEdit(group: $itemGroup, groups: $groups);
    }

    public function updateGroup(Request $request, ItemGroup $itemGroup): RedirectResponse
    {
        $data = $this->validatedGroup($request, $itemGroup);
        $itemGroup->update($data);

        return redirect()
            ->route('admin.groups.index')
            ->with('success', 'تم تحديث مجموعة الأصناف.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedItem(Request $request): array
    {
        return $request->validate([
            'item_group_id' => ['required', 'exists:item_groups,id'],
            'name' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'in:offset,screen,signage,digital'],
            'pricing_mode' => ['required', 'in:fixed,per_sqm,tiered'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'default_wastage_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function itemPayload(array $data): array
    {
        return [
            'item_group_id' => $data['item_group_id'],
            'name' => $data['name'],
            'activity_type' => $data['activity_type'],
            'pricing_mode' => $data['pricing_mode'],
            'base_price' => $data['base_price'],
            'default_wastage_percent' => $data['default_wastage_percent'] ?? PricingService::defaultWastageForActivity($data['activity_type']),
            'description' => $data['description'] ?? null,
            'is_active' => request()->boolean('is_active', true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedGroup(Request $request, ?ItemGroup $group = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'exists:item_groups,id',
                function ($attribute, $value, $fail) use ($group) {
                    if ($group && (int) $value === (int) $group->id) {
                        $fail('لا يمكن أن تكون المجموعة أباً لنفسها.');
                    }
                },
            ],
            'activity_type' => ['required', 'in:offset,screen,signage,digital,raw_material'],
        ]);
    }
}
