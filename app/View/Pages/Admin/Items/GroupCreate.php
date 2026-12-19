<?php

namespace App\View\Pages\Admin\Items;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class GroupCreate extends Page
{
    /**
     * @param  Collection<int, \App\Models\ItemGroup>  $groups
     * @param  Collection<int, \App\Models\ActivityType>  $activityTypes
     */
    public function __construct(
        public Collection $groups,
        public Collection $activityTypes = new Collection,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.group-create');
    }
}
