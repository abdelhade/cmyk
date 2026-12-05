<?php

namespace App\View\Components\Admin\Customers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Form extends Component
{
    public bool $isEdit;

    public function __construct(
        public ?Customer $customer = null,
    ) {
        $this->isEdit = $customer !== null;
    }

    public function render(): View
    {
        return view('components.admin.customers.form');
    }
}
