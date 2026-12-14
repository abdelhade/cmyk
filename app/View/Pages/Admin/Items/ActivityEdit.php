<?php

namespace App\View\Pages\Admin\Items;

use App\Models\ActivityType;
use App\View\Page;
use Illuminate\Contracts\View\View;

class ActivityEdit extends Page
{
    public function __construct(public ActivityType $activity) {}

    public function render(): View
    {
        return view('pages.admin.items.activity-edit');
    }
}
