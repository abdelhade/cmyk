<?php

namespace App\View\Pages\Admin\CustomerCategories;

use App\Models\CustomerCategory;
use App\View\Page;
use Illuminate\Contracts\View\View;

class Edit extends Page
{
    public function __construct(
        public CustomerCategory $category,
    ) {}

    public function render(): View
    {
        return view('pages.admin.customer-categories.edit');
    }
}
