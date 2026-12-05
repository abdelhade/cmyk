<?php

namespace App\View\Pages\Admin\Items;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  Collection<int, \App\Models\Item>  $items
     * @param  Collection<int, \App\Models\ItemGroup>  $groups
     * @param  array{q: string, activity_type: string, pricing_mode: string, group_id: string, status: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $items,
        public Collection $groups,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.items.index';
    }
}
