<?php

namespace App\View\Pages\Admin\SalesInvoices;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class Index extends Page
{
    /**
     * @param  LengthAwarePaginator<int, \App\Models\Order>  $orders
     * @param  array{q: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $orders,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.sales-invoices.index');
    }
}
