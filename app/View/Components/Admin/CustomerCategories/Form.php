<?php

namespace App\View\Components\Admin\CustomerCategories;

use App\Models\CustomerCategory;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Form extends Component
{
    public function __construct(
        public ?CustomerCategory $category = null,
    ) {}

    public function render(): View
    {
        return view('components.admin.customer-categories.form');
    }
}
