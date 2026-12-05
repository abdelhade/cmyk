<?php

namespace App\View\Pages\Admin\Items;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class GroupCreate extends Page
{
    /**
     * @param  Collection<int, \App\Models\ItemGroup>  $groups
     */
    public function __construct(
        public Collection $groups,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.group-create');
    }
}
