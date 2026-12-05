<?php

namespace App\View\Pages\Admin\PurchaseOrders;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /**
     * @param  Collection<int, \App\Models\Supplier>  $suppliers
     * @param  list<array{item_name?: string, quantity?: mixed, unit_price?: mixed, line_total?: mixed}>  $lines
     */
    public function __construct(
        public Collection $suppliers,
        public array $lines = [],
    ) {
        if ($this->lines === []) {
            $this->lines = [
                ['item_name' => '', 'quantity' => 1, 'unit_price' => '', 'line_total' => ''],
            ];
        }
    }

    public function render(): View
    {
        return view('pages.admin.purchase-orders.create');
    }
}
