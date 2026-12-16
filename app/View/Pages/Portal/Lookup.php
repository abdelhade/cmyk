<?php

namespace App\View\Pages\Portal;

use App\Models\ActivityType;
use App\Models\Item;
use App\Models\Order;
use App\Support\PortalAccess;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class Lookup extends Page
{
    /** @var Collection<int, Order> */
    public Collection $verifiedOrders;

    /** @var Collection<int, Item> */
    public Collection $items;

    /** @var array<string, string> */
    public array $activities;

    public string $activeTab;

    public function __construct(Request $request)
    {
        $ids = PortalAccess::verifiedIds($request);

        $this->verifiedOrders = $ids === []
            ? collect()
            : Order::query()->whereIn('id', $ids)->orderByDesc('id')->get(['id', 'order_number', 'title', 'stage']);

        $this->items = Item::query()
            ->where('is_active', true)
            ->where('activity_type', '!=', 'raw_material')
            ->orderBy('activity_type')
            ->orderBy('name')
            ->get();

        $this->activities = ActivityType::orderSlugMap();

        $this->activeTab = ($request->old('form_mode') === 'create' || $request->query('tab') === 'new')
            ? 'new'
            : 'track';
    }

    public function render(): View
    {
        return view('pages.portal.lookup');
    }
}
