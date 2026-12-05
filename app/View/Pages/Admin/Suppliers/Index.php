<?php

namespace App\View\Pages\Admin\Suppliers;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  Collection<int, \App\Models\Supplier>  $suppliers
     * @param  array{q: string, type: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $suppliers,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.suppliers.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.suppliers.index';
    }
}
