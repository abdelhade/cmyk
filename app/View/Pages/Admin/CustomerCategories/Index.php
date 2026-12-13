<?php

namespace App\View\Pages\Admin\CustomerCategories;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  Collection<int, \App\Models\CustomerCategory>  $categories
     * @param  array{q: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $categories,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.customer-categories.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.customer-categories.index';
    }

    public function canCreate(): bool
    {
        return auth()->user()?->hasPermission('customer_categories.create') ?? false;
    }
}
