<?php

namespace App\View\Pages\Admin\Items;

use App\Models\ActivityType;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class ActivityShow extends Page
{
    use BuildsSortUrls;

    /**
     * @param Collection<int, \App\Models\Item>      $items
     * @param Collection<int, \App\Models\ItemGroup> $groups
     * @param array<string, string>                  $filters
     */
    public function __construct(
        public ActivityType $activity,
        public Collection $items,
        public Collection $groups,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.items.activity-show');
    }

    protected function indexRoute(): string
    {
        return 'admin.activities.show';
    }
}
