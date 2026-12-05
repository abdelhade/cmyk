<?php

namespace App\View\Pages\Admin\Suppliers;

use App\Models\Supplier;
use App\View\Page;
use Illuminate\Contracts\View\View;

class Edit extends Page
{
    public function __construct(
        public Supplier $supplier,
    ) {}

    public function render(): View
    {
        return view('pages.admin.suppliers.edit');
    }
}
