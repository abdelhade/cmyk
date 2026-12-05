<?php

namespace App\View\Pages\Admin\Orders;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /**
     * @param  Collection<int, \App\Models\Customer>  $customers
     * @param  Collection<int, \App\Models\Item>  $items
     */
    public function __construct(
        public Collection $customers,
        public Collection $items,
    ) {}

    public function render(): View
    {
        return view('pages.admin.orders.create');
    }
}
