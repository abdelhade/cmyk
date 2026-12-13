<?php

namespace App\View\Pages\Admin\Customers;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /**
     * @param  Collection<int, \App\Models\CustomerCategory>  $categories
     */
    public function __construct(
        public Collection $categories,
    ) {}

    public function render(): View
    {
        return view('pages.admin.customers.create');
    }
}
