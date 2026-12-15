<?php

namespace App\View\Pages\Admin\Suppliers;

use App\Models\Supplier;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;

class Index extends Page
{
    use BuildsSortUrls;

    /** @var array<int, float> */
    public array $balances;

    /**
     * @param  LengthAwarePaginator<int, Supplier>  $suppliers
     * @param  array{q: string, type: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $suppliers,
        public array $filters,
    ) {
        $ids = array_map(fn (Supplier $s) => $s->id, $suppliers->items());
        $this->balances = Supplier::balancesForIds($ids);
    }

    public function render(): View
    {
        return view('pages.admin.suppliers.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.suppliers.index';
    }
}
