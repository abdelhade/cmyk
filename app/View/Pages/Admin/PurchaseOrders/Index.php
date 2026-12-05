<?php

namespace App\View\Pages\Admin\PurchaseOrders;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  Collection<int, \App\Models\PurchaseOrder>  $purchaseOrders
     * @param  Collection<int, \App\Models\Supplier>  $suppliers
     * @param  Collection<int, \App\Models\Account>  $cashAccounts
     * @param  Collection<int, \App\Models\OutsourceJob>  $outsourceJobs
     * @param  array{q: string, status: string, supplier_id: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $purchaseOrders,
        public Collection $suppliers,
        public Collection $cashAccounts,
        public Collection $outsourceJobs,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.purchase-orders.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.po.index';
    }
}
