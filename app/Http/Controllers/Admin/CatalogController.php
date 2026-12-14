<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityType;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Services\PricingService;
use App\View\Pages\Admin\Groups\Index as GroupsIndex;
use App\View\Pages\Admin\Items\ActivityCreate;
use App\View\Pages\Admin\Items\ActivityEdit;
use App\View\Pages\Admin\Items\ActivityIndex;
use App\View\Pages\Admin\Items\ActivityShow;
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

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('admin.activities.index');
    }

    public function legacyItemsList(Request $request): Index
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

    // ─── الأنشطة ────────────────────────────────────────────────────────────

    public function activitiesIndex(): ActivityIndex
    {
        $activities = ActivityType::withCount(['items', 'groups'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return new ActivityIndex(activities: $activities);
    }

    public function activityCreate(): ActivityCreate
    {
        return new ActivityCreate();
    }

    public function activityStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', 'max:100', 'unique:activity_types,slug', 'regex:/^[a-z0-9_]+$/'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        ActivityType::create($data);

        return redirect()->route('admin.activities.index')->with('success', 'تمت إضافة النشاط بنجاح.');
    }

    public function activityEdit(ActivityType $activity): ActivityEdit
    {
        return new ActivityEdit(activity: $activity);
    }

    public function activityUpdate(Request $request, ActivityType $activity): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', 'max:100', 'unique:activity_types,slug,'.$activity->id, 'regex:/^[a-z0-9_]+$/'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $activity->update($data);

        return redirect()->route('admin.activities.index')->with('success', 'تم تحديث النشاط.');
    }

    public function activityShow(Request $request, ActivityType $activity): ActivityShow
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'name';
        $dir  = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $groups = ItemGroup::where('activity_type_id', $activity->id)
            ->with('parent')
            ->orderBy('name')
            ->get();

        $items = Item::query()
            ->where('activity_type_id', $activity->id)
            ->with('group.parent')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)->orWhere('description', 'like', $q);
                });
            })
            ->when($request->filled('pricing_mode'), fn ($q) => $q->where('pricing_mode', $request->string('pricing_mode')))
            ->when($request->filled('group_id'), fn ($q) => $q->where('item_group_id', $request->integer('group_id')))
            ->when($request->filled('status'), function ($query) use ($request) {
                $s = $request->string('status');
                if ($s === 'active') $query->where('is_active', true);
                elseif ($s === 'inactive') $query->where('is_active', false);
            })
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->get();

        return new ActivityShow(
            activity: $activity,
            items: $items,
            groups: $groups,
            filters: [
                'q'            => $request->string('q')->toString(),
                'pricing_mode' => $request->string('pricing_mode')->toString(),
                'group_id'     => $request->string('group_id')->toString(),
                'status'       => $request->string('status')->toString(),
                'sort'         => $sort,
                'dir'          => $dir,
            ],
        );
    }

    public function create(): Create
    {
        $activityId = request()->query('activity_type_id');
        $groups = ItemGroup::with('parent')
            ->when($activityId, fn ($q) => $q->where('activity_type_id', $activityId))
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();

        return new Create(groups: $groups);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $this->validatedItem($request);
        Item::create($this->itemPayload($data));

        $activityId = $data['activity_type_id'] ?? null;
        $redirect = $activityId
            ? route('admin.activities.show', $activityId)
            : route('admin.activities.index');

        return redirect($redirect)->with('success', 'تمت إضافة الصنف للكتالوج بنجاح.');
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

        $activityId = $item->activity_type_id;
        $redirect = $activityId
            ? route('admin.activities.show', $activityId)
            : route('admin.activities.index');

        return redirect($redirect)->with('success', 'تم تحديث الصنف بنجاح.');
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
        $activityType = ActivityType::find($data['activity_type_id']);
        $data['activity_type'] = $activityType?->slug ?? 'offset';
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
        $activityType = ActivityType::find($data['activity_type_id']);
        $data['activity_type'] = $activityType?->slug ?? 'offset';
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
            'item_group_id'            => ['required', 'exists:item_groups,id'],
            'activity_type_id'         => ['required', 'exists:activity_types,id'],
            'name'                     => ['required', 'string', 'max:255'],
            'activity_type'            => ['nullable', 'string', 'max:100'],
            'pricing_mode'             => ['required', 'in:fixed,per_sqm,tiered'],
            'base_price'               => ['required', 'numeric', 'min:0'],
            'default_wastage_percent'  => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description'              => ['nullable', 'string'],
            'is_active'                => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function itemPayload(array $data): array
    {
        $activityType = ActivityType::find($data['activity_type_id']);

        return [
            'item_group_id'           => $data['item_group_id'],
            'activity_type_id'        => $data['activity_type_id'],
            'name'                    => $data['name'],
            'activity_type'           => $activityType?->slug ?? ($data['activity_type'] ?? 'offset'),
            'pricing_mode'            => $data['pricing_mode'],
            'base_price'              => $data['base_price'],
            'default_wastage_percent' => $data['default_wastage_percent'] ?? PricingService::defaultWastageForActivity($activityType?->slug ?? 'offset'),
            'description'             => $data['description'] ?? null,
            'is_active'               => request()->boolean('is_active', true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedGroup(Request $request, ?ItemGroup $group = null): array
    {
        return $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'activity_type_id' => ['required', 'exists:activity_types,id'],
            'parent_id'        => [
                'nullable',
                'exists:item_groups,id',
                function ($attribute, $value, $fail) use ($group) {
                    if ($group && (int) $value === (int) $group->id) {
                        $fail('لا يمكن أن تكون المجموعة أباً لنفسها.');
                    }
                },
            ],
            'activity_type' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
