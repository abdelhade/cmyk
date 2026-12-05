<?php

namespace App\View\Pages\Admin\Customers;

use App\Models\Customer;
use App\View\Page;
use Illuminate\Contracts\View\View;

class Edit extends Page
{
    public function __construct(
        public Customer $customer,
    ) {}

    public function render(): View
    {
        return view('pages.admin.customers.edit');
    }
}
