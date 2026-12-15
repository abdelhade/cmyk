<?php

namespace App\View\Pages\Admin\Customers;

use App\Models\Customer;
use App\Models\CustomerCategory;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /** @var array<int, float> customer id => current balance */
    public array $balances;

    /**
     * @param  LengthAwarePaginator<int, Customer>  $customers
     * @param  Collection<int, string>  $priceLists
     * @param  Collection<int, CustomerCategory>  $categories
     * @param  array{q: string, price_list: string, customer_category_id: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $customers,
        public Collection $priceLists,
        public Collection $categories,
        public array $filters,
    ) {
        $ids = array_map(fn (Customer $c) => $c->id, $customers->items());
        $this->balances = Customer::balancesForIds($ids);
    }

    public function render(): View
    {
        return view('pages.admin.customers.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.customers.index';
    }
}
