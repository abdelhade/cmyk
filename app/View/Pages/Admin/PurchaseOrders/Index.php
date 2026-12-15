<?php

namespace App\View\Pages\Admin\PurchaseOrders;

use App\Models\Account;
use App\Models\OutsourceJob;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  LengthAwarePaginator<int, PurchaseOrder>  $purchaseOrders
     * @param  Collection<int, Supplier>  $suppliers
     * @param  Collection<int, Account>  $cashAccounts
     * @param  Collection<int, OutsourceJob>  $outsourceJobs
     * @param  array{q: string, status: string, supplier_id: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $purchaseOrders,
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
