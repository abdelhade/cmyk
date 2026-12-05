<?php

namespace App\View\Pages\Admin\Orders;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  LengthAwarePaginator<int, \App\Models\Order>  $orders
     * @param  array<int, array{name: string, dept: string}>  $stages
     * @param  array{q: string, stage: string, activity_type: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $orders,
        public array $stages,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.orders.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.orders.index';
    }
}
