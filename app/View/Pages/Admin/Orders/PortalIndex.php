<?php

namespace App\View\Pages\Admin\Orders;

use App\Models\ActivityType;
use App\Models\Order;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class PortalIndex extends Page
{
    use BuildsSortUrls;

    /** @var array<string, string> */
    public array $activities;

    /**
     * @param  LengthAwarePaginator<int, Order>  $orders
     * @param  array<int, array{name: string, dept: string}>  $stages
     * @param  array{q: string, stage: string, activity_type: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $orders,
        public array $stages,
        public array $filters,
        public int $newOrdersCount,
        public int $unreadNotificationsCount,
        array $activities = [],
    ) {
        $this->activities = $activities !== [] ? $activities : ActivityType::orderSlugMap();
    }

    public function render(): View
    {
        return view('pages.admin.orders.portal-index');
    }

    protected function indexRoute(): string
    {
        return 'admin.portal-orders.index';
    }
}
