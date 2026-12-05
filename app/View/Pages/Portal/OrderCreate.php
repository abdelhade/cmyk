<?php

namespace App\View\Pages\Portal;

use App\Models\Customer;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class OrderCreate extends Page
{
    /**
     * @param  Collection<int, \App\Models\Item>  $items
     */
    public function __construct(
        public Customer $customer,
        public Collection $items,
    ) {}

    public function render(): View
    {
        return view('pages.portal.order-create');
    }
}
