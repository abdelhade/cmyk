<?php

namespace App\View\Pages\Admin\Items;

use App\Models\Item;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Edit extends Page
{
    /**
     * @param  Collection<int, \App\Models\ItemGroup>  $groups
     */
    public function __construct(
        public Item $item,
        public Collection $groups,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.edit');
    }
}
