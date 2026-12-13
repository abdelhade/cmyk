<?php

namespace App\View\Pages\Portal;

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

    public function __construct(Request $request)
    {
        $ids = PortalAccess::verifiedIds($request);

        $this->verifiedOrders = $ids === []
            ? collect()
            : Order::query()->whereIn('id', $ids)->orderByDesc('id')->get(['id', 'order_number', 'title', 'stage']);
    }

    public function render(): View
    {
        return view('pages.portal.lookup');
    }
}
