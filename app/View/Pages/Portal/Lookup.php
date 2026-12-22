<?php

namespace App\View\Pages\Portal;

use App\Models\ActivityType;
use App\Models\Customer;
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

    public string $prefillName = '';

    public string $prefillPhone = '';

    /** بيانات طلب سابق لإعادة الطلب (Reorder pre-fill) */
    public array $reorderData = [];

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

        // إذا قادم من Reorder يفتح تاب الطلب الجديد مباشرة
        $hasReorder = $request->session()->has('portal_reorder');
        $this->activeTab = ($request->old('form_mode') === 'create'
            || $request->query('tab') === 'new'
            || $hasReorder)
            ? 'new'
            : 'track';

        // سحب بيانات الـ Reorder من السيشن (مرة واحدة فقط ثم حذفها)
        if ($hasReorder) {
            $this->reorderData = (array) $request->session()->pull('portal_reorder', []);
        }

        // pre-fill من بيانات العميل الموثق في الجلسة
        if ($ids !== [] && $request->old('form_mode') !== 'create') {
            $firstOrder = Order::with('customer')->find($ids[0]);
            if ($firstOrder?->customer instanceof Customer) {
                $this->prefillName  = $firstOrder->customer->name;
                $this->prefillPhone = (string) $firstOrder->customer->phone;
            }
        }
    }

    public function render(): View
    {
        return view('pages.portal.lookup');
    }
}
