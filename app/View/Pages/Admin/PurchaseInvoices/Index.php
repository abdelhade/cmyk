<?php

namespace App\View\Pages\Admin\PurchaseInvoices;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class Index extends Page
{
    /**
     * @param  LengthAwarePaginator<int, \App\Models\PurchaseOrder>  $purchaseOrders
     * @param  array{q: string, status: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $purchaseOrders,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.purchase-invoices.index');
    }
}
