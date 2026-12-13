<?php

namespace App\View\Components\Admin\Customers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Form extends Component
{
    public bool $isEdit;

    /**
     * @param  Collection<int, \App\Models\CustomerCategory>  $categories
     */
    public function __construct(
        public ?Customer $customer = null,
        public Collection $categories = new Collection,
    ) {
        $this->isEdit = $customer !== null;
    }

    public function render(): View
    {
        return view('components.admin.customers.form');
    }
}
