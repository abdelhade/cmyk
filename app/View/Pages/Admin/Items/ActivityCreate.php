<?php

namespace App\View\Pages\Admin\Items;

use App\View\Page;
use Illuminate\Contracts\View\View;

class ActivityCreate extends Page
{
    public function render(): View
    {
        return view('pages.admin.items.activity-create');
    }
}
