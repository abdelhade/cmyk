<?php

namespace App\View\Pages\Admin\Customers;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /** @var array<int, float> customer id => current balance */
    public array $balances;

    /**
     * @param  Collection<int, \App\Models\Customer>  $customers
     * @param  Collection<int, string>  $priceLists
     * @param  Collection<int, \App\Models\CustomerCategory>  $categories
     * @param  array{q: string, price_list: string, customer_category_id: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $customers,
        public Collection $priceLists,
        public Collection $categories,
        public array $filters,
    ) {
        $this->balances = $customers
            ->mapWithKeys(fn ($customer) => [$customer->id => $customer->currentBalance()])
            ->all();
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
