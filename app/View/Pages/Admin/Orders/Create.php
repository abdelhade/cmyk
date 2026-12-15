<?php

namespace App\View\Pages\Admin\Orders;

use App\Models\ActivityType;
use App\Models\Customer;
use App\Models\Item;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /** @var array<string, string> */
    public array $activities;

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Item>  $items
     * @param  array<string, string>  $activities
     */
    public function __construct(
        public Collection $customers,
        public Collection $items,
        array $activities = [],
    ) {
        $this->activities = $activities !== [] ? $activities : ActivityType::orderSlugMap();
    }

    public function render(): View
    {
        return view('pages.admin.orders.create');
    }
}
