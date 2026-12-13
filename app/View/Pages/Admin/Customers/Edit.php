<?php

namespace App\View\Pages\Admin\Customers;

use App\Models\Customer;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Edit extends Page
{
    /**
     * @param  Collection<int, \App\Models\CustomerCategory>  $categories
     */
    public function __construct(
        public Customer $customer,
        public Collection $categories,
    ) {}

    public function render(): View
    {
        return view('pages.admin.customers.edit');
    }
}
