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
     */
    public function __construct(
        public ItemGroup $group,
        public Collection $groups,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.group-edit');
    }
}
