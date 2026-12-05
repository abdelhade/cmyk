<?php

namespace App\View\Pages\Admin\Customers;

use App\View\Page;
use Illuminate\Contracts\View\View;

class Create extends Page
{
    public function render(): View
    {
        return view('pages.admin.customers.create');
    }
}
