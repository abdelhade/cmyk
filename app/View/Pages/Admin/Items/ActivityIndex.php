<?php

namespace App\View\Pages\Admin\Items;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class ActivityIndex extends Page
{
    /** @param Collection<int, \App\Models\ActivityType> $activities */
    public function __construct(public Collection $activities) {}

    public function render(): View
    {
        return view('pages.admin.items.activity-index');
    }
}
