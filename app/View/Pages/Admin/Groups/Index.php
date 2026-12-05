<?php

namespace App\View\Pages\Admin\Groups;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    /**
     * @param  Collection<int, \App\Models\ItemGroup>  $groups
     * @param  array{q: string, activity_type: string}  $filters
     */
    public function __construct(
        public Collection $groups,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.groups.index');
    }
}
