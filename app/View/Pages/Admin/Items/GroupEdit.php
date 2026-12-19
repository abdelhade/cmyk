<?php

namespace App\View\Pages\Admin\Items;

use App\Models\ItemGroup;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class GroupEdit extends Page
{
    /**
     * @param  Collection<int, ItemGroup>  $groups
     * @param  Collection<int, \App\Models\ActivityType>  $activityTypes
     */
    public function __construct(
        public ItemGroup $group,
        public Collection $groups,
        public Collection $activityTypes = new Collection,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.group-edit');
    }
}
