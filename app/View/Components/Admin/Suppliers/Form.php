<?php

namespace App\View\Components\Admin\Suppliers;

use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Form extends Component
{
    public bool $isEdit;

    public function __construct(
        public ?Supplier $supplier = null,
    ) {
        $this->isEdit = $supplier !== null;
    }

    public function render(): View
    {
        return view('components.admin.suppliers.form');
    }
}
